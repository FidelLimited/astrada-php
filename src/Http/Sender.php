<?php

declare(strict_types=1);

namespace Astrada\Http;

use Astrada\Exceptions\AstradaConnectionException;
use Astrada\Exceptions\AstradaTimeoutException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends one request through a Guzzle handler under a RetryPolicy (see there for the rules).
 *
 * @internal
 */
final class Sender
{
    /** curl errors where nothing reached the API: the host did not resolve, the connection was refused. */
    private const CONNECT_ERRNOS = [5, 6, 7];
    /** curl errors of a failed TLS setup: never retried, as urllib3 does not retry an SSLError. */
    private const TLS_ERRNOS = [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91];
    private const TIMEOUT_ERRNO = 28;

    /** @var callable(RequestInterface, array<string, mixed>): \GuzzleHttp\Promise\PromiseInterface */
    private $handler;
    /** @var callable(float): void */
    private $sleep;
    /** @var callable(): float */
    private $random;

    /**
     * @param callable(RequestInterface, array<string, mixed>): \GuzzleHttp\Promise\PromiseInterface $handler
     * @param callable(float): void $sleep
     * @param (callable(): float)|null $random a number in [0, 1) for the Retry-After jitter
     *     (default: mt_rand)
     */
    public function __construct(callable $handler, callable $sleep, ?callable $random = null)
    {
        $this->handler = $handler;
        $this->sleep = $sleep;
        $this->random = $random ?? static fn (): float => mt_rand() / (mt_getrandmax() + 1);
    }

    /** @param callable(float): void $sleep */
    public function withSleep(callable $sleep): self
    {
        return new self($this->handler, $sleep, $this->random);
    }

    /**
     * The jitter added to a Retry-After wait, as a fraction of it: uniform in [0, 0.25). The API
     * sends the same Retry-After to every throttled call, so waiting exactly that long would send a
     * client's parallel calls back at the same instant; up to 25% more spreads them out, and never
     * waits less than the API asked.
     */
    public function retryAfterJitter(): float
    {
        $u = ($this->random)();
        // Kept below 1 by a margin floats can tell apart from 1 after the multiply (1 - epsilon is
        // not enough: 1 + 0.25 * (1 - epsilon) rounds to 1.25), so the wait stays under 1.25 times
        // Retry-After.
        return is_nan($u) ? 0.0 : RetryPolicy::RETRY_AFTER_JITTER * min(max($u, 0.0), 1.0 - 1e-9);
    }

    public function sleep(float $seconds): void
    {
        ($this->sleep)(max(0.0, $seconds));
    }

    /**
     * The response, after the retries the policy allows.
     *
     * @param array<string, mixed> $options Guzzle request options
     * @param callable(\Throwable): \Throwable|null $noAnswer the exception to throw when no answer
     *     arrived (default: AstradaConnectionException or AstradaTimeoutException naming the URL)
     */
    public function send(
        RequestInterface $request,
        array $options,
        RetryPolicy $policy,
        ?string $correlationId = null,
        ?callable $noAnswer = null,
    ): ResponseInterface {
        $method = strtoupper($request->getMethod());
        $total = $connect = $read = $status = $policy->retries;
        $history = 0;
        while (true) {
            if ($request->getBody()->isSeekable()) {
                $request->getBody()->rewind();
            }
            try {
                $response = ($this->handler)($request, $options)->wait();
            } catch (ConnectException | RequestException $e) {
                if ($e instanceof RequestException && $e->getResponse() !== null) {
                    $response = $e->getResponse();
                } else {
                    $kind = self::kind($e);
                    if ($kind === 'other' || ($kind === 'read' && !$policy->allows($method))) {
                        throw $this->noAnswer($request, $e, $correlationId, $noAnswer);
                    }
                    $total--;
                    if ($kind === 'connect') {
                        $connect--;
                    } else {
                        $read--;
                    }
                    if (min($total, $connect, $read, $status) < 0) {
                        throw $this->noAnswer($request, $e, $correlationId, $noAnswer);
                    }
                    $history++;
                    $this->sleep(RetryPolicy::backoff($history));
                    continue;
                }
            } catch (TransferException $e) {
                // Any other transfer failure: no answer, and not retried (urllib3's "other" count is 0).
                throw $this->noAnswer($request, $e, $correlationId, $noAnswer);
            }

            $code = $response->getStatusCode();
            $retryAfterHeader = $response->hasHeader('Retry-After') ? $response->getHeaderLine('Retry-After') : null;
            if (!$policy->isRetry($method, $code, $retryAfterHeader !== null, $total)) {
                return $response;
            }
            $retryAfter = RetryPolicy::retryAfter($retryAfterHeader);
            if (in_array($code, RetryPolicy::RETRY_AFTER_STATUSES, true)
                && $retryAfter !== null && $retryAfter > RetryPolicy::MAX_RETRY_AFTER) {
                // The API asked for a longer wait than the SDK waits: return the answer now.
                return $response;
            }
            $total--;
            $status--;
            if (min($total, $connect, $read, $status) < 0) {
                return $response;
            }
            $history++;
            // The 60 s cap above is checked against the value the API sent, before the jitter.
            $this->sleep($retryAfter !== null && $retryAfter > 0
                ? $retryAfter * (1 + $this->retryAfterJitter())
                : RetryPolicy::backoff($history));
        }
    }

    /**
     * 'connect' when nothing reached the API (retried for every method), 'read' when the request may
     * have reached it (a timeout, a broken connection: retried only for the allowed methods), 'other'
     * for a failed TLS setup (not retried).
     */
    public static function kind(ConnectException|RequestException $e): string
    {
        $context = $e->getHandlerContext();
        $errno = isset($context['errno']) && is_int($context['errno']) ? $context['errno'] : null;
        if ($errno !== null) {
            if (in_array($errno, self::CONNECT_ERRNOS, true)) {
                return 'connect';
            }
            if (in_array($errno, self::TLS_ERRNOS, true)) {
                return 'other';
            }
            if ($errno === self::TIMEOUT_ERRNO) {
                // A timeout before any byte of the request went out is a connect timeout.
                $sent = $context['request_size'] ?? 0;
                return is_numeric($sent) && (int) $sent === 0 ? 'connect' : 'read';
            }
            return 'read';
        }
        // No cURL error code (another handler, such as Guzzle's StreamHandler). A timeout may have
        // happened after the request went out, so it counts as 'read' (the safe side: not retried
        // for a method that is not allowed); otherwise Guzzle's type says whether a connection was made.
        if (self::mentionsTimeout($e)) {
            return 'read';
        }
        return $e instanceof ConnectException ? 'connect' : 'read';
    }

    /**
     * A timeout: cURL's CURLE_OPERATION_TIMEDOUT (28) in Guzzle's handler context, or a message that
     * says so ("Operation timed out"), which is all a handler without codes (Guzzle's StreamHandler)
     * gives. The message is read with plain string checks, as the code before them did with a regex.
     */
    public static function isTimeout(\Throwable $e): bool
    {
        if ($e instanceof RequestException || $e instanceof ConnectException) {
            if (($e->getHandlerContext()['errno'] ?? null) === self::TIMEOUT_ERRNO) {
                return true;
            }
        }
        return self::mentionsTimeout($e);
    }

    /**
     * Whether the message, with its spaces removed and in lower case, holds "timedout" or "timeout"
     * ("Operation timed out", "TIMEOUT"). As loose as the regex it replaces: "lifetime out" fits too.
     */
    private static function mentionsTimeout(\Throwable $e): bool
    {
        $text = str_replace(' ', '', strtolower($e->getMessage()));
        return str_contains($text, 'timedout') || str_contains($text, 'timeout');
    }

    /** @param callable(\Throwable): \Throwable|null $noAnswer */
    private function noAnswer(RequestInterface $request, \Throwable $e, ?string $correlationId, ?callable $noAnswer): \Throwable
    {
        if ($noAnswer !== null) {
            return $noAnswer($e);
        }
        $uri = $request->getUri()->withQuery('')->withFragment('');
        $reason = sprintf('Could not reach %s: %s: %s', (string) $uri, (new \ReflectionClass($e))->getShortName(), $e->getMessage());
        $class = self::isTimeout($e) ? AstradaTimeoutException::class : AstradaConnectionException::class;
        return new $class(0, $reason, null, [], $correlationId, null, null, $e);
    }
}
