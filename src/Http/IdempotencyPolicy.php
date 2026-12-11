<?php

declare(strict_types=1);

namespace Astrada\Http;

use Astrada\Internal\Numbers;
use Psr\Http\Message\ResponseInterface;

/**
 * Idempotency keys on creates: a port of the Python SDK's astrada/_idempotency.py.
 *
 * A create whose operation declares an Idempotency-Key header (listed from the API definitions in
 * IdempotentRoutes when the SDK is built) is sent with a key: the one you pass
 * (`idempotencyKey:` on the resource methods), else a new UUID. Only those creates are retried,
 * always under the same key, with the normal retry rules (408, 429, 5xx, timeouts and connection
 * errors), plus a 409 IDEMPOTENCY_KEY_IN_FLIGHT (the first request with that key is still running).
 * A 422 IDEMPOTENCY_KEY_REUSED (same key, other body) is never retried and throws
 * IdempotencyKeyReusedException. A create whose operation does not declare the header is never sent
 * twice.
 *
 * @internal
 */
final class IdempotencyPolicy
{
    public const HEADER = 'Idempotency-Key';
    public const REPLAYED_HEADER = 'Idempotent-Replayed';
    public const IN_FLIGHT_CODE = 'IDEMPOTENCY_KEY_IN_FLIGHT';

    /**
     * True when the operation at $method $path of $api ('main' or 'banking') declares an
     * Idempotency-Key header. $path is the request path with the base URL's own path removed.
     */
    public static function declared(string $method, string $path, string $api): bool
    {
        $path = strtolower(rawurldecode($path));
        if ($path === '') {
            $path = '/';
        }
        $verb = strtoupper($method);
        foreach (IdempotentRoutes::ROUTES[$api] ?? [] as [$routeMethod, $template]) {
            if ($routeMethod === $verb && RouteTemplate::matches($template, $path)) {
                return true;
            }
        }
        return false;
    }

    /** A 409 whose code says the first request with this key is still running. */
    public static function inFlight(ResponseInterface $response): bool
    {
        if ($response->getStatusCode() !== 409) {
            return false;
        }
        $body = (string) $response->getBody();
        if ($response->getBody()->isSeekable()) {
            $response->getBody()->rewind();
        }
        try {
            $parsed = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }
        if (!is_array($parsed)) {
            return false;
        }
        return ($parsed['code'] ?? null) === self::IN_FLIGHT_CODE
            || ($parsed['errorCode'] ?? null) === self::IN_FLIGHT_CODE;
    }

    /**
     * The wait before resending after a 409 in flight: Retry-After when the API gives one, plus
     * the fraction $jitter returns (Sender::retryAfterJitter(), up to 25%; called only then) so
     * parallel creates spread out, but null (stop retrying) when the value sent asks for more than
     * 60 s; else 0.5 s doubling, at most 8 s. A malformed Retry-After means the usual backoff.
     *
     * This reads Retry-After unlike RetryPolicy::retryAfter() on purpose, as the Python SDK does: its
     * _idempotency.wait_seconds uses float() here (so 1.5 is waited and an HTTP date means the usual
     * backoff), while its general retries use urllib3's parser (whole seconds or an HTTP date; 1.5
     * is malformed). Keep the two as they are, so both SDKs wait the same.
     *
     * @param (callable(): float)|null $jitter
     */
    public static function waitSeconds(ResponseInterface $response, int $attempt, ?callable $jitter = null): ?float
    {
        $value = $response->hasHeader('Retry-After') ? $response->getHeaderLine('Retry-After') : null;
        if ($value !== null) {
            $wait = Numbers::parseFloat($value);
            if ($wait !== null) {
                $wait = is_nan($wait) ? 0.0 : max(0.0, $wait);
                if ($wait > RetryPolicy::MAX_RETRY_AFTER) {
                    return null;
                }
                return $wait * (1 + ($jitter === null ? 0.0 : $jitter()));
            }
        }
        return min(8.0, 0.5 * (2 ** $attempt));
    }
}
