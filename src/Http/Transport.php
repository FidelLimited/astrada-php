<?php

declare(strict_types=1);

namespace Astrada\Http;

use Astrada\Auth\AuthenticationClient;
use Astrada\Exceptions\ApiException;
use Astrada\Version;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * The HTTP layer under every generated API class: sign-in, x-correlation-id, User-Agent,
 * Idempotency-Key, retries, the resend after a 401 and the typed exceptions. A port of the Python
 * SDK's ApiClient.call_api and astrada/_idempotency.py.
 *
 * Each API ('main', 'banking', 'sandbox') gets its own Guzzle client from guzzle(); they share the
 * sign-in, the settings and the handler that sends the requests.
 *
 * @internal
 */
final class Transport
{
    public const CORRELATION_HEADER = 'x-correlation-id';

    /** @var list<array{correlationId?: ?string, idempotencyKey?: ?string}> */
    private array $context = [];
    private ?ResponseInfo $lastResponse = null;
    private readonly string $basePath;

    /**
     * @param (callable(): void)|null $sandboxCheck throws SandboxOnlyException unless the client is set
     *     up for the sandbox; run before every call of the sandbox API, before the sign-in
     * @param (callable(): string)|null $newId a new UUID; for tests
     */
    public function __construct(
        private readonly Sender $sender,
        public readonly ?AuthenticationClient $auth,
        #[\SensitiveParameter] private readonly ?string $accessToken,
        public readonly string $baseUrl,
        public readonly ?int $retries,
        public readonly float $timeout,
        private readonly mixed $sandboxCheck = null,
        private readonly mixed $newId = null,
    ) {
        $path = parse_url($baseUrl, PHP_URL_PATH);
        $this->basePath = is_string($path) ? rtrim($path, '/') : '';
    }

    /** A Guzzle client for one API's generated classes. */
    public function guzzle(string $api): GuzzleClient
    {
        $stack = new HandlerStack(function (RequestInterface $request, array $options) use ($api): PromiseInterface {
            try {
                return Create::promiseFor($this->call($api, $request, $options));
            } catch (\Throwable $e) {
                return Create::rejectionFor($e);
            }
        });
        $stack->push(Middleware::prepareBody(), 'prepare_body');
        return new GuzzleClient(['handler' => $stack, 'http_errors' => false]);
    }

    /**
     * Run $call with per-call options: the x-correlation-id to send (default: a new UUID per
     * request) and an Idempotency-Key for a create (default: a new UUID on the creates that take
     * one).
     *
     * @template T
     * @param array{correlationId?: ?string, idempotencyKey?: ?string} $options
     * @param callable(): T $call
     * @return T
     */
    public function with(array $options, callable $call): mixed
    {
        $this->context[] = $options;
        try {
            return $call();
        } catch (\Astrada\ApiException | \Astrada\Banking\ApiException | \Astrada\Sandbox\ApiException $e) {
            // The generated classes throw their own ApiException only for a 2xx body that is not
            // JSON; callers catch this SDK's exceptions, so it is passed on as one of them.
            throw new \Astrada\Exceptions\ResponseValidationException($e->getMessage(), $e->getCode(),
                is_string($e->getResponseBody()) ? $e->getResponseBody() : null, $e);
        } finally {
            array_pop($this->context);
        }
    }

    /** The status and headers of the last answer, or null before the first call. */
    public function lastResponse(): ?ResponseInfo
    {
        return $this->lastResponse;
    }

    /** A new random (version 4) UUID. */
    public function newId(): string
    {
        if ($this->newId !== null) {
            return ($this->newId)();
        }
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4),
            substr($hex, 16, 4), substr($hex, 20));
    }

    /**
     * Send one request of $api and return its 2xx answer; any other answer is thrown as its
     * ApiException subclass.
     *
     * @param array<string, mixed> $options Guzzle request options
     */
    public function call(string $api, RequestInterface $request, array $options = []): ResponseInterface
    {
        // Cleared first, so a call that gets no answer never leaves the previous call's answer here.
        $this->lastResponse = null;
        $context = $this->context === [] ? [] : $this->context[count($this->context) - 1];
        $method = strtoupper($request->getMethod());

        // The sandbox check runs before anything is sent, the sign-in included.
        if ($api === 'sandbox' && $this->sandboxCheck !== null) {
            ($this->sandboxCheck)();
        }

        // One x-correlation-id per call (one already set, the caller's, or a new UUID), sent on
        // each of its retries, the resend after a 401 and the idempotent resends.
        $correlationId = trim($request->getHeaderLine(self::CORRELATION_HEADER));
        if ($correlationId === '') {
            $correlationId = ($context['correlationId'] ?? null) ?: $this->newId();
            $request = $request->withHeader(self::CORRELATION_HEADER, $correlationId);
        }
        $request = $request->withHeader('User-Agent', 'astrada-php/' . Version::VERSION);

        if (trim($request->getHeaderLine('Authorization')) === '') {
            if ($this->accessToken !== null) {
                $request = $request->withHeader('Authorization', 'Bearer ' . $this->accessToken);
            } elseif ($this->auth !== null) {
                $request = $request->withHeader('Authorization', $this->auth->getAccessToken());
            }
        }

        $callerKey = $context['idempotencyKey'] ?? null;
        if (is_string($callerKey) && $callerKey !== '' && trim($request->getHeaderLine(IdempotencyPolicy::HEADER)) === '') {
            $request = $request->withHeader(IdempotencyPolicy::HEADER, $callerKey);
        }

        $options['timeout'] = $this->timeout;
        $options['allow_redirects'] = ['max' => 5, 'protocols' => ['https', 'http'], 'referer' => false];
        // The sandbox deletes cascade and answer only when done. A second call while the first still
        // runs is not safe, so they are never retried, and they wait at least 300 seconds for the
        // answer (connecting keeps the client's timeout).
        $noRetry = $api === 'sandbox' && $method === 'DELETE';
        if ($noRetry && $this->timeout > 0) {
            $options['connect_timeout'] = $this->timeout;
            $options['timeout'] = max($this->timeout, RetryPolicy::SANDBOX_DELETE_TIMEOUT);
        }

        $idempotent = !$noRetry && IdempotencyPolicy::declared($method, $this->path($request), $api);
        if ($idempotent && trim($request->getHeaderLine(IdempotencyPolicy::HEADER)) === '') {
            $request = $request->withHeader(IdempotencyPolicy::HEADER, $this->newId());
        }
        $policy = $noRetry ? RetryPolicy::none() : ($idempotent ? RetryPolicy::withPost($this->retries) : RetryPolicy::forCalls($this->retries));

        $response = $this->sender->send($request, $options, $policy, $correlationId);
        if ($idempotent) {
            // Sent again after each 409 IDEMPOTENCY_KEY_IN_FLIGHT while retries remain. Each send
            // carries the normal retries, so a create is sent at most (1 + retries) * (1 + retries)
            // times, all under one key.
            $maxRetries = max(0, $this->retries ?? RetryPolicy::DEFAULT_MAX_RETRIES);
            for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
                if (!IdempotencyPolicy::inFlight($response)) {
                    break;
                }
                $wait = IdempotencyPolicy::waitSeconds($response, $attempt, $this->sender->retryAfterJitter(...));
                if ($wait === null) {
                    break; // the API asked for a longer wait than the SDK waits: throw it now
                }
                $this->sender->sleep($wait);
                $response = $this->sender->send($request, $options, $policy, $correlationId);
            }
        }

        if ($response->getStatusCode() === 401) {
            $response = $this->signInAgainAfter401($response, $request, $options, $policy, $correlationId, $noRetry);
        }

        $this->lastResponse = new ResponseInfo($response->getStatusCode(), $response->getHeaders(), $correlationId);
        $status = $response->getStatusCode();
        if ($status < 200 || $status > 299) {
            throw ApiException::fromResponse($response, $correlationId);
        }
        return $response;
    }

    /**
     * A 401 to a call sent with this client's own sign-in: the token was revoked or expired early.
     * Forget it, sign in once more and send the call once more. A second 401 is returned as it is
     * (it throws UnauthorizedException), so this never loops. A call that carried a token of its own
     * (accessToken) is not repeated. The sandbox deletes (never sent twice) only forget the token,
     * so the next call signs in again.
     *
     * @param array<string, mixed> $options
     */
    private function signInAgainAfter401(
        ResponseInterface $response,
        RequestInterface $request,
        array $options,
        RetryPolicy $policy,
        string $correlationId,
        bool $noRetry,
    ): ResponseInterface {
        $sent = $request->getHeaderLine('Authorization');
        if ($this->accessToken !== null || $this->auth === null || $sent === '' || !$this->auth->invalidate($sent)) {
            return $response;
        }
        if ($noRetry) {
            return $response;
        }
        $request = $request->withHeader('Authorization', $this->auth->getAccessToken());
        return $this->sender->send($request, $options, $policy, $correlationId);
    }

    /** The request path without the base URL's own path (a proxy prefix). */
    private function path(RequestInterface $request): string
    {
        $path = $request->getUri()->getPath();
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }
        return $path === '' ? '/' : $path;
    }
}
