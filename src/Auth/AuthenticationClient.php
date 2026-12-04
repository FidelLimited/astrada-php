<?php

declare(strict_types=1);

namespace Astrada\Auth;

use Astrada\Exceptions\ApiException;
use Astrada\Exceptions\AstradaConnectionException;
use Astrada\Exceptions\AstradaTimeoutException;
use Astrada\Exceptions\AuthenticationException;
use Astrada\Exceptions\ForbiddenException;
use Astrada\Exceptions\NotFoundException;
use Astrada\Exceptions\RateLimitException;
use Astrada\Exceptions\ServerException;
use Astrada\Http\RetryPolicy;
use Astrada\Http\Sender;
use Astrada\Internal\Numbers;
use Astrada\Version;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Psr\SimpleCache\CacheInterface;

/**
 * OAuth2 client-credentials sign-in with a token cache: a port of the Python SDK's
 * astrada/auth_client.py.
 *
 * One AuthenticationClient serves every API group of a Client (the card APIs, banking and the
 * sandbox), so they share one token. The token is requested on the first call, cached, and
 * requested again shortly before it expires: 30 seconds before, or half its lifetime for a token
 * that lasts less than a minute.
 *
 * With a PSR-16 cache (the Client's tokenCache), the token is also kept there, keyed by base URL,
 * account, client id and a hash of the client secret, so a new Client in the next PHP-FPM request
 * reuses it instead of signing in again, and a wrong or rotated secret never gets the cached token.
 * The cache is only an optimisation: a cache that fails is ignored and the client signs in.
 *
 * A sign-in refused with 400 or 401 throws AuthenticationException with the token endpoint's own
 * message. A 429 or 5xx from the token endpoint is retried with backoff like other calls, then
 * throws RateLimitException or ServerException, so an outage of the sign-in does not look like bad
 * credentials. The API call is never sent without a token.
 *
 * When the API answers 401 to a call made with a token from here (the token was revoked or expired
 * early), invalidate() forgets it; the client then signs in again and sends that call once more.
 */
final class AuthenticationClient
{
    private const EXPIRY_MARGIN_SECONDS = 30;
    private const CACHE_KEY_PREFIX = 'astrada.token.';

    private ?AccessToken $cachedToken = null;
    private float $tokenExpiry = 0;
    /** @var list<string> the Authorization values handed out lately, newest last */
    private array $issued = [];
    public readonly string $basePath;
    public readonly float $timeout;
    /** @var callable(): float */
    private $clock;

    /**
     * @param string $accountId the Astrada account ID (the sign-in realm)
     * @param string $basePath the environment's base URL, for example https://api.sandbox.astrada.co
     * @param float|null $timeout seconds to wait for the token endpoint (default 60)
     * @param int|null $retries the client's retry count; a 429, a 5xx or a timeout from the token
     *     endpoint is retried under it
     * @param (callable(): float)|null $clock the current Unix time; for tests
     * @param CacheInterface|null $cache a PSR-16 cache to keep the token in between processes
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $clientId,
        #[\SensitiveParameter] private readonly string $clientSecret,
        string $basePath,
        private readonly Sender $sender,
        ?float $timeout = null,
        public readonly ?int $retries = null,
        ?callable $clock = null,
        private readonly ?CacheInterface $cache = null,
    ) {
        $this->basePath = rtrim($basePath, '/');
        $this->timeout = $timeout ?? RetryPolicy::DEFAULT_TIMEOUT;
        $this->clock = $clock ?? static fn (): float => microtime(true);
    }

    public function tokenUrl(): string
    {
        return sprintf('%s/auth/realms/%s/protocol/openid-connect/token', $this->basePath, $this->accountId);
    }

    /**
     * The Authorization header value ("Bearer ..."), signing in first if needed.
     *
     * @throws AuthenticationException the token endpoint refused the credentials (400 or 401)
     * @throws RateLimitException the token endpoint answered 429, after the retries
     * @throws ServerException the token endpoint answered 5xx, after the retries
     * @throws NotFoundException no such account (404)
     * @throws AstradaConnectionException the token endpoint could not be reached
     */
    public function getAccessToken(): string
    {
        if (!$this->isTokenValid() && !$this->loadFromCache()) {
            $this->cacheToken($this->requestNewToken());
        }
        assert($this->cachedToken !== null);
        $value = self::format($this->cachedToken);
        if (!in_array($value, $this->issued, true)) {
            $this->issued[] = $value;
            if (count($this->issued) > 8) {
                array_shift($this->issued);
            }
        }
        return $value;
    }

    /**
     * The API refused $authorization (a 401): forget it if it is the cached token.
     *
     * Returns true when $authorization came from this sign-in, so signing in again can help; false
     * for a value this sign-in never gave out.
     */
    public function invalidate(string $authorization): bool
    {
        if (!in_array($authorization, $this->issued, true)) {
            return false;
        }
        if ($this->cachedToken !== null && self::format($this->cachedToken) === $authorization) {
            $dropped = $this->cachedToken->accessToken;
            $this->cachedToken = null;
            $this->tokenExpiry = 0;
            // The shared entry goes only while it still holds the refused token: another worker may
            // already have signed in again and stored a fresh one, which must stay. Not atomic (get,
            // compare, delete), but it keeps one stale worker from wiping every worker's token.
            $this->deleteShared($dropped);
        }
        return true;
    }

    /**
     * Forget the cached token, so the next call signs in again. With a PSR-16 cache this also
     * deletes the shared entry, so every process that uses that cache signs in again on its next
     * call.
     */
    public function clearCache(): void
    {
        $this->cachedToken = null;
        $this->tokenExpiry = 0;
        $this->deleteShared(null);
    }

    /**
     * The PSR-16 key of this sign-in's token: base URL, account, client id and a sha256 of the
     * client secret, hashed again so that the key holds only characters PSR-16 allows. A wrong or
     * rotated secret gives another key, so it misses the cache and has to sign in.
     */
    public function cacheKey(): string
    {
        return self::CACHE_KEY_PREFIX . hash('sha256', $this->basePath . "\n" . $this->accountId . "\n"
            . $this->clientId . "\n" . hash('sha256', $this->clientSecret));
    }

    /** Delete the shared entry: always, or (with $onlyIf) only while it holds that access token. */
    private function deleteShared(?string $onlyIf): void
    {
        if ($this->cache === null) {
            return;
        }
        try {
            if ($onlyIf !== null) {
                $entry = $this->cache->get($this->cacheKey());
                if (self::entryToken($entry) !== $onlyIf) {
                    return;
                }
            }
            $this->cache->delete($this->cacheKey());
        } catch (\Throwable) {
            // The cache is an optimisation; a failing one is ignored.
        }
    }

    /** A sign-in with other credentials of the same account and environment (same transport). */
    public function withCredentials(string $clientId, #[\SensitiveParameter] string $clientSecret): self
    {
        return new self($this->accountId, $clientId, $clientSecret, $this->basePath, $this->sender,
            $this->timeout, $this->retries, $this->clock);
    }

    /** Request a new token, bypassing the cache. */
    public function requestNewToken(): AccessToken
    {
        $request = new Request(
            'POST',
            $this->tokenUrl(),
            [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
                'User-Agent' => 'astrada-php/' . Version::VERSION,
            ],
            http_build_query([
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'client_credentials',
            ], '', '&', PHP_QUERY_RFC1738),
        );
        $base = $this->basePath;
        $response = $this->sender->send(
            $request,
            // Never follow a redirect: it would send the client secret to another address.
            ['timeout' => $this->timeout, 'allow_redirects' => false, 'http_errors' => false],
            RetryPolicy::withPost($this->retries),
            null,
            static function (\Throwable $e) use ($base): \Throwable {
                $class = Sender::isTimeout($e) ? AstradaTimeoutException::class : AstradaConnectionException::class;
                return new $class(0, sprintf('Could not reach the Astrada login at %s: %s', $base, $e->getMessage()),
                    null, [], null, null, null, $e);
            },
        );

        $status = $response->getStatusCode();
        $text = (string) $response->getBody();
        $data = [];
        if ($text !== '') {
            try {
                $parsed = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
                if (is_array($parsed) && ($parsed === [] || !array_is_list($parsed))) {
                    $data = $parsed;
                }
            } catch (\JsonException) {
            }
        }

        if ($status >= 200 && $status < 300 && isset($data['access_token']) && is_string($data['access_token'])) {
            return new AccessToken(
                $data['access_token'],
                isset($data['token_type']) && is_string($data['token_type']) ? $data['token_type'] : null,
                self::expiresIn($data['expires_in'] ?? null),
                isset($data['scope']) && is_string($data['scope']) ? $data['scope'] : null,
            );
        }

        $headers = $response->getHeaders();
        if ($status >= 300 && $status < 400) {
            // The origin only: a redirect's query string can carry tokens, so neither the Location
            // header nor the redirect page goes into the exception.
            $target = 'another address';
            $location = $response->getHeaderLine('Location');
            try {
                $resolved = UriResolver::resolve(new Uri($this->tokenUrl()), new Uri($location));
                if (in_array($resolved->getScheme(), ['http', 'https'], true) && $resolved->getHost() !== '') {
                    $target = $resolved->getScheme() . '://' . $resolved->getAuthority();
                    $userInfo = $resolved->getUserInfo();
                    if ($userInfo !== '') {
                        $target = $resolved->getScheme() . '://' . substr($resolved->getAuthority(), strlen($userInfo) + 1);
                    }
                }
            } catch (\InvalidArgumentException) {
                // A malformed Location: say only that it redirects.
            }
            foreach (array_keys($headers) as $name) {
                if (strtolower((string) $name) === 'location') {
                    unset($headers[$name]);
                }
            }
            throw new ApiException(
                $status,
                sprintf('Login failed (%d): the login answered with a redirect to %s. The SDK does not send '
                    . 'the client secret there; check baseUrl (%s).', $status, $target, $this->basePath),
                null,
                $headers,
            );
        }

        $error = isset($data['error']) && is_string($data['error']) ? $data['error'] : null;
        $description = $data['error_description'] ?? null;
        $message = (is_string($description) && $description !== '' ? $description : null)
            ?? $error
            ?? ($text !== '' ? mb_substr(trim($text), 0, 200) : '');
        if ($message === '') {
            $message = $response->getReasonPhrase();
        }
        $reason = sprintf('Login failed (%d): %s.%s', $status, $message, self::hint($status, $error));
        $class = self::errorClass($status);
        throw new $class($status, $reason, $text, $headers, null, $error, is_string($description) ? $description : null);
    }

    private static function format(AccessToken $token): string
    {
        $type = $token->tokenType ?? '';
        if ($type === '' || strtolower($type) === 'bearer') {
            $type = 'Bearer';
        }
        return $type . ' ' . $token->accessToken;
    }

    private function cacheToken(AccessToken $token): void
    {
        $this->cachedToken = $token;
        // 30 seconds before the end, or half the lifetime of a token shorter than a minute, so a
        // short-lived token is still used rather than expired on arrival.
        $margin = min(self::EXPIRY_MARGIN_SECONDS, intdiv(max(0, $token->expiresIn), 2));
        $this->tokenExpiry = ($this->clock)() + $token->expiresIn - $margin;
        $ttl = (int) floor($this->tokenExpiry - ($this->clock)());
        if ($this->cache === null || $ttl <= 0) {
            return;
        }
        try {
            $this->cache->set($this->cacheKey(), [
                'accessToken' => $token->accessToken,
                'tokenType' => $token->tokenType,
                'expiresIn' => $token->expiresIn,
                'scope' => $token->scope,
                'validUntil' => $this->tokenExpiry,
            ], $ttl);
        } catch (\Throwable) {
            // The cache is an optimisation; a failing one is ignored.
        }
    }

    /** True when the PSR-16 cache had a token for this sign-in that is still valid; it is then in use. */
    private function loadFromCache(): bool
    {
        if ($this->cache === null) {
            return false;
        }
        try {
            $entry = $this->cache->get($this->cacheKey());
        } catch (\Throwable) {
            return false;
        }
        $token = self::entryToken($entry);
        if ($token === null || !is_array($entry)
            || !is_numeric($entry['validUntil'] ?? null) || ($this->clock)() >= (float) $entry['validUntil']) {
            return false;
        }
        $this->cachedToken = new AccessToken(
            $token,
            is_string($entry['tokenType'] ?? null) ? $entry['tokenType'] : null,
            is_int($entry['expiresIn'] ?? null) ? $entry['expiresIn'] : 0,
            is_string($entry['scope'] ?? null) ? $entry['scope'] : null,
        );
        $this->tokenExpiry = (float) $entry['validUntil'];
        return true;
    }

    /** The access token a shared cache entry holds, or null when the entry is not a usable one. */
    private static function entryToken(mixed $entry): ?string
    {
        if (!is_array($entry) || !is_string($entry['accessToken'] ?? null) || $entry['accessToken'] === '') {
            return null;
        }
        return $entry['accessToken'];
    }

    private function isTokenValid(): bool
    {
        return $this->cachedToken !== null && ($this->clock)() < $this->tokenExpiry;
    }

    /** Seconds the token lasts; 300 when the token endpoint leaves it out, sends null or a non-number. */
    private static function expiresIn(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_bool($value)) {
            return (int) $value;
        }
        if (is_float($value) && is_finite($value)) {
            return (int) $value;
        }
        if (is_string($value)) {
            return Numbers::parseInt($value) ?? 300;
        }
        return 300;
    }

    /** @return class-string<ApiException> the exception for an unsuccessful sign-in */
    private static function errorClass(int $status): string
    {
        return match (true) {
            $status === 400, $status === 401 => AuthenticationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 && $status <= 599 => ServerException::class,
            $status === 403 => ForbiddenException::class,
            $status === 404 => NotFoundException::class,
            default => ApiException::class,
        };
    }

    private static function hint(int $status, ?string $error): string
    {
        if ($status === 404) {
            return ' Check accountId: no such account in this environment.';
        }
        if (($status === 400 || $status === 401) && in_array($error, ['invalid_client', 'unauthorized_client', null], true)) {
            return ' Check clientId and clientSecret, and that they were made in this environment'
                . ' (sandbox and production credentials are separate).';
        }
        if ($status === 429) {
            return ' Too many logins in a short time; this is not a credentials problem. Retry later.';
        }
        if ($status >= 500 && $status <= 599) {
            return ' The login service is unavailable; this is not a credentials problem. Retry later.';
        }
        return '';
    }
}
