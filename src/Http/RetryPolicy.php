<?php

declare(strict_types=1);

namespace Astrada\Http;

use Astrada\Internal\Numbers;

/**
 * The retry rules: a port of the Python SDK's urllib3 Retry settings (astrada/_retry.py there),
 * rule for rule.
 *
 * - Connection failures (nothing reached the API: the host did not resolve, the connection was
 *   refused, TLS failed) are retried for every method.
 * - A timeout or a connection that broke after the request went out is retried only for the
 *   allowed methods (GET, HEAD, PUT, DELETE and OPTIONS, plus POST for an idempotent create and
 *   for the sign-in).
 * - A response with status 408, 429, 500, 502, 503 or 504 is retried only for the allowed methods.
 *   A 413, 429 or 503 with a Retry-After header is retried too (for the allowed methods).
 * - Waits: none before the first retry, then 1 s, 2 s, 4 s, at most 8 s (urllib3's backoff with a
 *   factor of 0.5). A Retry-After header on the response is waited instead, when it is a positive
 *   number of seconds or an HTTP date, plus up to 25% more at random so a client's parallel calls
 *   spread out; a Retry-After longer than 60 s (the value sent, before that addition) on a 413, 429
 *   or 503 ends the retries at once, so the SDK never retries earlier than the API asked.
 * - When the retries run out, the last response is returned (and thrown as its exception, such as
 *   RateLimitException); after a connection failure the last failure is thrown.
 *
 * @internal
 */
final class RetryPolicy
{
    public const DEFAULT_TIMEOUT = 60.0;
    public const DEFAULT_MAX_RETRIES = 2;
    /** Seconds the sandbox-only deletes wait at least (they answer when the cascading delete is done). */
    public const SANDBOX_DELETE_TIMEOUT = 300.0;
    public const RETRY_STATUSES = [408, 429, 500, 502, 503, 504];
    public const RETRY_AFTER_STATUSES = [413, 429, 503];
    public const IDEMPOTENT_METHODS = ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS'];
    /** The longest Retry-After wait the SDK honours, in seconds; a longer one ends the retries. */
    public const MAX_RETRY_AFTER = 60.0;
    public const BACKOFF_FACTOR = 0.5;
    public const BACKOFF_MAX = 8.0;
    /** A Retry-After wait is that long plus up to this fraction more, at random (Sender::retryAfterJitter()). */
    public const RETRY_AFTER_JITTER = 0.25;

    /** @param list<string> $allowedMethods */
    private function __construct(public readonly int $retries, public readonly array $allowedMethods)
    {
    }

    /** The rules for API calls: $retries retries (default 2) for the idempotent methods. */
    public static function forCalls(?int $retries): self
    {
        return new self(max(0, $retries ?? self::DEFAULT_MAX_RETRIES), self::IDEMPOTENT_METHODS);
    }

    /**
     * The same rules with POST allowed: for an idempotent create (the key makes a repeat a replay)
     * and for the sign-in (asking for a token again changes nothing).
     */
    public static function withPost(?int $retries): self
    {
        return new self(max(0, $retries ?? self::DEFAULT_MAX_RETRIES), [...self::IDEMPOTENT_METHODS, 'POST']);
    }

    /** No retries at all (the sandbox-only deletes: a second call while the first runs is not safe). */
    public static function none(): self
    {
        return new self(0, []);
    }

    public function allows(string $method): bool
    {
        return in_array(strtoupper($method), $this->allowedMethods, true);
    }

    /** urllib3's Retry.is_retry. */
    public function isRetry(string $method, int $status, bool $hasRetryAfter, int $totalLeft): bool
    {
        if (!$this->allows($method)) {
            return false;
        }
        if (in_array($status, self::RETRY_STATUSES, true)) {
            return true;
        }
        return $totalLeft > 0 && $hasRetryAfter && in_array($status, self::RETRY_AFTER_STATUSES, true);
    }

    /** Seconds to wait before the retry after $consecutiveErrors failed attempts (urllib3's backoff). */
    public static function backoff(int $consecutiveErrors): float
    {
        if ($consecutiveErrors <= 1) {
            return 0.0;
        }
        return min(self::BACKOFF_MAX, self::BACKOFF_FACTOR * (2 ** ($consecutiveErrors - 1)));
    }

    /**
     * The Retry-After wait in seconds (urllib3's parse_retry_after): whole seconds or an HTTP date,
     * never negative; null when the header is missing or malformed ("1.5"): a bad header then
     * means the usual backoff, not an error that hides the real answer.
     *
     * The 409 IDEMPOTENCY_KEY_IN_FLIGHT resend reads Retry-After another way on purpose
     * (IdempotencyPolicy::waitSeconds(), which says why); do not merge the two.
     */
    public static function retryAfter(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        // Whole seconds: ASCII digits only, with any ASCII whitespace around them.
        $seconds = trim($value, " \t\n\r\x0b\x0c");
        if ($seconds !== '' && ctype_digit($seconds)) {
            return (float) (int) $seconds;
        }
        $when = Numbers::parseHttpDate($value);
        if ($when === null) {
            return null;
        }
        return max(0.0, $when - microtime(true));
    }
}
