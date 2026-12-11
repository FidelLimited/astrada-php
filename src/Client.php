<?php

declare(strict_types=1);

namespace Astrada;

use Astrada\Auth\AuthenticationClient;
use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\SandboxOnlyException;
use Astrada\Exceptions\UnexpectedScopesException;
use Astrada\Http\ResponseInfo;
use Astrada\Http\RetryPolicy;
use Astrada\Http\RouteTemplate;
use Astrada\Http\SandboxRoutes;
use Astrada\Http\Sender;
use Astrada\Http\Transport;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Utils;

/**
 * The Astrada API client: one object for the card APIs, the Banking API and the sandbox simulations.
 *
 *     $client = new Astrada\Client(
 *         environment: 'sandbox',
 *         accountId: '...', clientId: '...', clientSecret: '...',
 *     );
 *     $page = $client->subaccounts->list(limit: 10);
 *
 * The client signs in on the first call and keeps the token until shortly before it expires; the
 * card APIs, the Banking API and $client->sandbox share that one sign-in. A refused sign-in throws
 * AuthenticationException with the reason the sign-in service gave.
 */
final class Client
{
    public readonly Resources\BinLookup $binLookup;
    public readonly Resources\Cards $cards;
    public readonly Resources\CardSubscriptions $cardSubscriptions;
    public readonly Resources\CardVerifications $cardVerifications;
    public readonly Resources\EnrollmentLinks $enrollmentLinks;
    public readonly Resources\EnrollmentMethods $enrollmentMethods;
    public readonly Resources\NetworkBulkEnrollments $networkBulkEnrollments;
    public readonly Resources\NetworkBulkFeeds $networkBulkFeeds;
    public readonly Resources\Subaccounts $subaccounts;
    public readonly Resources\TransactionMessages $transactionMessages;
    public readonly Resources\Transactions $transactions;
    /** Webhook endpoints (to receive deliveries, see Astrada\Webhook\WebhookHandler). */
    public readonly Resources\Webhooks $webhooks;
    public readonly Resources\BankAccounts $bankAccounts;
    public readonly Resources\BankLinks $bankLinks;
    public readonly Resources\BankSubscriptions $bankSubscriptions;
    public readonly Resources\BankTransactions $bankTransactions;
    public readonly Resources\TransactionMatches $transactionMatches;
    /** The sandbox-only simulations and deletes; refused outside the sandbox. */
    public readonly Resources\Sandbox $sandbox;

    /** The main API's generated Configuration (host, user agent, debug settings). */
    public readonly Configuration $configuration;
    public readonly Banking\Configuration $bankingConfiguration;
    public readonly Sandbox\Configuration $sandboxConfiguration;
    /** The sign-in and token cache, shared by every API group; null for a client made with accessToken. */
    public readonly ?AuthenticationClient $auth;

    private readonly string $environment;
    private readonly string $baseUrl;
    private readonly Transport $transport;

    /**
     * @param string $environment 'sandbox' or 'production' (required, so a sandbox script never
     *     reaches production by accident). Credentials belong to one environment.
     * @param string|null $accountId your Astrada account ID; default: the ASTRADA_ACCOUNT_ID
     *     environment variable
     * @param string|null $clientId your API client's ID; default: ASTRADA_CLIENT_ID
     * @param string|null $clientSecret your API client's secret; default: ASTRADA_CLIENT_SECRET
     * @param float|null $timeout seconds to wait for each request (default 60)
     * @param int|null $retries retries after a failed attempt (default 2; 0 turns retries off).
     *     Connection failures are retried for every call except the sandbox deletes (never
     *     retried); 408, 429, 5xx and timeouts only for GET, HEAD, PUT, DELETE and OPTIONS and for the
     *     creates that take an Idempotency-Key. Retry-After is honoured: the client waits that
     *     long plus up to 25% more at random, so parallel calls spread out.
     * @param string|null $accessToken a token you got yourself, instead of the three credentials
     * @param string|null $baseUrl another base URL for the environment (a proxy, or a local mock)
     * @param bool $sandboxBaseUrl mark $baseUrl as a sandbox, so $client->sandbox calls go to it
     *     (only with environment 'sandbox')
     * @param (callable(\Psr\Http\Message\RequestInterface, array<string, mixed>): \GuzzleHttp\Promise\PromiseInterface)|null $handler
     *     the Guzzle handler that sends the requests (default: Guzzle's own choice, curl when
     *     available); pass a GuzzleHttp\Handler\MockHandler in tests
     * @param (callable(float): void)|null $sleep how the client waits between retries (default:
     *     usleep); for tests
     * @param (callable(): float)|null $random a number in [0, 1) that sets the random part of a
     *     Retry-After wait (default: mt_rand); for tests
     * @param \Psr\SimpleCache\CacheInterface|null $tokenCache a PSR-16 cache for the access token
     *     (keyed by base URL, account and client id), so that a new Client in each PHP-FPM request
     *     reuses the token instead of signing in again. Use a cache only your application can read:
     *     it holds a bearer token
     */
    public function __construct(
        string $environment,
        ?string $accountId = null,
        ?string $clientId = null,
        #[\SensitiveParameter] ?string $clientSecret = null,
        ?float $timeout = null,
        ?int $retries = null,
        #[\SensitiveParameter] ?string $accessToken = null,
        ?string $baseUrl = null,
        bool $sandboxBaseUrl = false,
        ?callable $handler = null,
        ?callable $sleep = null,
        ?\Psr\SimpleCache\CacheInterface $tokenCache = null,
        ?callable $random = null,
    ) {
        if ($accessToken === null) {
            $accountId = $accountId ?: self::env('ASTRADA_ACCOUNT_ID');
            $clientId = $clientId ?: self::env('ASTRADA_CLIENT_ID');
            $clientSecret = $clientSecret ?: self::env('ASTRADA_CLIENT_SECRET');
            $missing = [];
            foreach (['accountId' => $accountId, 'clientId' => $clientId, 'clientSecret' => $clientSecret] as $name => $value) {
                if ($value === null || $value === '') {
                    $missing[] = $name;
                }
            }
            if ($missing !== []) {
                throw new ApiValueException(sprintf('Missing %s: pass them, or set ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and '
                    . 'ASTRADA_CLIENT_SECRET', implode(', ', $missing)));
            }
        }
        self::requireHttpsForAstrada($baseUrl);
        $this->environment = Environment::name($environment);
        $this->baseUrl = $baseUrl !== null ? rtrim(trim($baseUrl), '/') : Environment::baseUrl($this->environment);
        $timeout ??= RetryPolicy::DEFAULT_TIMEOUT;

        $handler ??= Utils::chooseHandler();
        $sleep ??= static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000));
        };
        $loginSender = new Sender($handler, $sleep, $random);
        $apiSender = new Sender((Middleware::redirect())($handler), $sleep, $random);
        $this->auth = $accessToken === null
            ? new AuthenticationClient((string) $accountId, (string) $clientId, (string) $clientSecret, $this->baseUrl,
                $loginSender, $timeout, $retries, null, $tokenCache)
            : null;
        $sandboxCheck = function () use ($sandboxBaseUrl): void {
            self::checkSandbox($this->environment, $this->baseUrl, $sandboxBaseUrl);
        };
        $this->transport = new Transport($apiSender, $this->auth, $accessToken, $this->baseUrl, $retries, $timeout, $sandboxCheck);

        $userAgent = 'astrada-php/' . Version::VERSION;
        $this->configuration = (new Configuration())->setHost($this->baseUrl)->setUserAgent($userAgent);
        $this->bankingConfiguration = (new Banking\Configuration())->setHost($this->baseUrl)->setUserAgent($userAgent);
        $this->sandboxConfiguration = (new Sandbox\Configuration())->setHost($this->baseUrl)->setUserAgent($userAgent);
        $main = $this->transport->guzzle('main');
        $banking = $this->transport->guzzle('banking');
        $sandbox = $this->transport->guzzle('sandbox');
        $c = $this->configuration;
        $b = $this->bankingConfiguration;
        $s = $this->sandboxConfiguration;
        $t = $this->transport;

        $this->binLookup = new Resources\BinLookup(new Api\BinLookupApi($main, $c), $t);
        $this->cards = new Resources\Cards(new Api\CardApi($main, $c), $t);
        $this->cardSubscriptions = new Resources\CardSubscriptions(new Api\CardSubscriptionApi($main, $c), $t);
        $this->cardVerifications = new Resources\CardVerifications(new Api\CardVerificationApi($main, $c), $t);
        $this->enrollmentLinks = new Resources\EnrollmentLinks(new Api\EnrollmentLinksApi($main, $c), $t);
        $this->enrollmentMethods = new Resources\EnrollmentMethods(new Api\EnrollmentMethodsApi($main, $c), $t);
        $this->networkBulkEnrollments = new Resources\NetworkBulkEnrollments(new Api\NetworkBulkEnrollmentsApi($main, $c), $t);
        $this->networkBulkFeeds = new Resources\NetworkBulkFeeds(new Api\NetworkBulkFeedsApi($main, $c), $t);
        $this->subaccounts = new Resources\Subaccounts(new Api\SubaccountsApi($main, $c), $t);
        $this->transactionMessages = new Resources\TransactionMessages(new Api\TransactionMessagesApi($main, $c), $t);
        $this->transactions = new Resources\Transactions(new Api\TransactionsApi($main, $c), $t, $this->transactionMessages);
        $this->webhooks = new Resources\Webhooks(new Api\WebhooksApi($main, $c), $t);
        $this->bankAccounts = new Resources\BankAccounts(new Banking\Api\BankAccountsApi($banking, $b), $t);
        $this->bankLinks = new Resources\BankLinks(new Banking\Api\BankLinksApi($banking, $b), $t);
        $this->bankSubscriptions = new Resources\BankSubscriptions(new Banking\Api\BankSubscriptionsApi($banking, $b), $t);
        $this->bankTransactions = new Resources\BankTransactions(new Banking\Api\BankTransactionsApi($banking, $b), $t);
        $this->transactionMatches = new Resources\TransactionMatches(new Banking\Api\TransactionMatchesApi($banking, $b), $t);
        $this->sandbox = new Resources\Sandbox(
            new Sandbox\Api\SubaccountsApi($sandbox, $s),
            new Sandbox\Api\CardSubscriptionApi($sandbox, $s),
            new Sandbox\Api\NetworkBulkFeedsApi($sandbox, $s),
            new Sandbox\Api\SandboxSimulationApi($sandbox, $s),
            $t,
        );
    }

    /** 'sandbox' or 'production'. */
    public function environment(): string
    {
        return $this->environment;
    }

    /** The base URL this client calls. */
    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * The status and headers of the answer to the last call this client made (null before the
     * first): ->requestId() to quote to Astrada support, ->idempotentReplayed() after a create.
     */
    public function lastResponse(): ?ResponseInfo
    {
        return $this->transport->lastResponse();
    }

    /**
     * A Guzzle client with this client's sign-in, retries and errors, for one API's generated classes
     * ('main', 'banking' or 'sandbox'): new Astrada\Api\CardApi($client->guzzle('main'), $client->configuration).
     */
    public function guzzle(string $api = 'main'): \GuzzleHttp\Client
    {
        if (!in_array($api, ['main', 'banking', 'sandbox'], true)) {
            throw new ApiValueException("guzzle() takes 'main', 'banking' or 'sandbox', not " . var_export($api, true));
        }
        return $this->transport->guzzle($api);
    }

    /**
     * Call an endpoint this SDK has no method for, with the same sign-in, retries and errors.
     *
     * Returns the parsed JSON body (as arrays), or null for an empty one. Every sandbox-only
     * operation (listed from the sandbox API definition when the SDK is built, such as
     * DELETE /subaccounts/{id}) and any /simulate path get the same sandbox check as
     * $client->sandbox, and the sandbox-only deletes are never retried and wait as long as
     * $client->sandbox's. The path follows one rule, the same in every Astrada SDK: `.` and `..`
     * are resolved and repeated or trailing slashes dropped; a raw `?`, `#`, `\`, space or control
     * character, a broken percent escape, or an encoded `/`, `\`, `.`, `?`, `#` or control character
     * is refused (send a space as %20).
     *
     * @param string $method 'GET', 'POST', 'PATCH', 'PUT' or 'DELETE'
     * @param string $path the path, starting with '/', for example '/subaccounts'
     * @param array<string, mixed>|null $query query parameters; a list is sent as one pair per item,
     *     and null values are left out
     * @param mixed $body a JSON-serialisable request body
     * @param string|null $correlationId the x-correlation-id to send (default: a new UUID)
     */
    public function request(string $method, string $path, ?array $query = null, mixed $body = null, ?string $correlationId = null): mixed
    {
        $path = self::normalisePath($path);
        // Compared decoded, so an encoded letter (/%73imulate) does not slip past the check.
        $decoded = strtolower(rawurldecode($path));
        $verb = strtoupper($method);
        $api = 'main';
        $sandboxOnly = false;
        foreach (SandboxRoutes::ROUTES as [$routeMethod, $template]) {
            if ($routeMethod === $verb && RouteTemplate::matches($template, $decoded)) {
                $sandboxOnly = true;
            }
        }
        if ($sandboxOnly || $decoded === '/simulate' || str_starts_with($decoded, '/simulate/')) {
            // Through the sandbox API's client: the sandbox check, and its deletes are never retried
            // and wait longer.
            $api = 'sandbox';
        }
        $queryString = self::queryString($query ?? []);
        $request = new Request(
            $verb,
            $this->baseUrl . $path . ($queryString === '' ? '' : '?' . $queryString),
            ['Accept' => 'application/json', 'Content-Type' => 'application/json'],
            $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
        );
        $response = $this->transport->with(['correlationId' => $correlationId], fn () => $this->transport->call($api, $request));
        $text = (string) $response->getBody();
        if (trim($text) === '') {
            return null;
        }
        return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * A short-lived token for the Unified Enrollment SDK v2 in the browser (its getAccessToken
     * option): your backend calls this and returns the token to the page as plain text, with no
     * "Bearer " in front.
     *
     * It is minted with your SDK client: the separate client id and secret Astrada gives you for
     * the browser. The token carries every scope that SDK client holds, so that client must hold
     * only the scopes the browser SDK needs. Never this client's own credentials: their token would
     * carry every backend scope. This client's clientId is refused unless this client calls the
     * sandbox API (a sandbox self sign-up gives one client for both).
     *
     * Pass $allowedScopes to check the token before it leaves your server: if it carries any other
     * scope, this throws instead of returning it. The token reaches every subaccount of your
     * account, so check on your server that the user may use the subaccountId the page opens. Each
     * call mints a new token (tokens last 5 minutes).
     *
     * @param list<string>|null $allowedScopes
     * @throws ApiValueException an empty clientId or clientSecret; this client's own clientId when this
     *     client does not call the sandbox API; a client made with accessToken
     * @throws UnexpectedScopesException the token carries a scope outside $allowedScopes, or the sign-in
     *     did not state its scopes
     */
    public function mintSdkAccessToken(string $clientId, #[\SensitiveParameter] string $clientSecret, ?array $allowedScopes = null): string
    {
        if ($this->auth === null) {
            throw new ApiValueException('mintSdkAccessToken needs a client made with accountId (not accessToken)');
        }
        if ($clientId === '' || $clientSecret === '') {
            throw new ApiValueException("mintSdkAccessToken needs your SDK client's clientId and clientSecret (one of them is empty)");
        }
        if ($clientId === $this->auth->clientId) {
            // Keyed on the host this client calls, not its environment label.
            try {
                self::checkSandbox($this->environment, $this->baseUrl, false);
            } catch (SandboxOnlyException) {
                throw new ApiValueException("mintSdkAccessToken takes your SDK client's credentials, not this backend "
                    . "client's: its token would carry every scope the backend client has");
            }
        }
        $token = $this->auth->withCredentials($clientId, $clientSecret)->requestNewToken();
        if ($allowedScopes !== null) {
            if ($token->scope === null || trim($token->scope) === '') {
                throw new UnexpectedScopesException([], "The login did not state the scopes of the SDK client's token, so "
                    . 'allowedScopes cannot be checked (the token is not returned).');
            }
            $scopes = self::words($token->scope);
            $extra = array_values(array_unique(array_diff($scopes, $allowedScopes)));
            sort($extra);
            if ($extra !== []) {
                throw new UnexpectedScopesException($extra, sprintf("The SDK client's token carries scopes outside allowedScopes: %s. "
                    . 'Remove them from the SDK client (the token is not returned).', implode(', ', $extra)));
            }
        }
        return $token->accessToken;
    }

    /**
     * The scopes of a token's space-separated scope text: split at any run of ASCII whitespace
     * (space, tab, line feed, carriage return, vertical tab, form feed), empty pieces left out.
     *
     * @return list<string>
     */
    private static function words(string $text): array
    {
        $spaced = strtr(trim($text), "\t\n\r\x0b\x0c", '     ');
        return array_values(array_filter(explode(' ', $spaced), static fn (string $word): bool => $word !== ''));
    }

    /**
     * Throws SandboxOnlyException unless the environment is 'sandbox' and the base URL is the sandbox
     * API, or a custom base URL outside Astrada marked with sandboxBaseUrl.
     */
    private static function checkSandbox(string $environment, string $baseUrl, bool $sandboxBaseUrl): void
    {
        if ($environment !== 'sandbox') {
            throw new SandboxOnlyException(sprintf('Sandbox-only calls (simulations and test-data deletes) only run in the sandbox; '
                . "this client's environment is '%s'.", $environment));
        }
        $parts = parse_url($baseUrl);
        $host = strtolower(($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : ''));
        if ($host === strtolower((string) parse_url(Environment::SANDBOX, PHP_URL_HOST))) {
            if (strtolower($parts['scheme'] ?? '') !== 'https') {
                // The sign-in sends the client secret: never over plain HTTP to the real sandbox.
                throw new SandboxOnlyException(sprintf("Sandbox-only calls to %s need https; this client's base URL is %s.",
                    Environment::SANDBOX, $baseUrl));
            }
            return;
        }
        $hostname = rtrim(strtolower($parts['host'] ?? ''), '.');
        $astradaHost = $hostname === 'astrada.co' || str_ends_with($hostname, '.astrada.co');
        // The marker is for hosts outside Astrada (a local mock, a proxy). An Astrada host other
        // than the sandbox API (production above all) is refused even when marked.
        if ($sandboxBaseUrl && !$astradaHost) {
            return;
        }
        throw new SandboxOnlyException(sprintf("Sandbox-only calls only run against %s; this client's base URL is %s. Pass "
            . 'sandboxBaseUrl: true to mark a custom base URL (a proxy or a local mock) as a sandbox.', Environment::SANDBOX, $baseUrl));
    }

    /**
     * Refuse a base URL without http(s), and a plain-HTTP one on an Astrada host: the sign-in sends
     * the client secret to it. A local mock (http://localhost:4010) is fine.
     */
    private static function requireHttpsForAstrada(?string $baseUrl): void
    {
        if ($baseUrl === null || $baseUrl === '') {
            return;
        }
        $parts = parse_url(trim($baseUrl));
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || ($parts['host'] ?? '') === '') {
            throw new ApiValueException(sprintf('baseUrl %s needs a scheme and a host, such as https://api.sandbox.astrada.co',
                var_export($baseUrl, true)));
        }
        $hostname = rtrim(strtolower($parts['host']), '.');
        if (($hostname === 'astrada.co' || str_ends_with($hostname, '.astrada.co')) && $scheme !== 'https') {
            throw new ApiValueException(sprintf('baseUrl %s is an Astrada host over %s; Astrada hosts need https, as the login '
                . 'sends the client secret', var_export($baseUrl, true), $scheme));
        }
    }

    /**
     * The query rule shared by the Astrada SDKs: a list is sent as one pair per item
     * (status=a&status=b), and null values and items are left out.
     *
     * @param array<string, mixed> $query
     */
    private static function queryString(array $query): string
    {
        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            foreach (is_array($value) ? $value : [$value] as $item) {
                if ($item === null) {
                    continue;
                }
                $text = is_bool($item) ? ($item ? 'true' : 'false') : (is_scalar($item) ? (string) $item : json_encode($item, JSON_THROW_ON_ERROR));
                $pairs[] = rawurlencode((string) $key) . '=' . rawurlencode($text);
            }
        }
        return implode('&', $pairs);
    }

    /** The one path rule of request(), the same in every Astrada SDK. */
    private static function normalisePath(string $path): string
    {
        if (!str_starts_with($path, '/')) {
            throw new ApiValueException("request() needs a path that starts with '/', got " . var_export($path, true));
        }
        if (preg_match('/[\x00-\x20\x7f]/', $path)) {
            throw new ApiValueException('request() does not take a space or control character (tab, CR, LF and the like) in the '
                . 'path; send a space as %20: ' . var_export($path, true));
        }
        if (preg_match('/[?#\\\\]/', $path)) {
            throw new ApiValueException("request() does not take a '?', '#' or '\\' in the path (pass query parameters with "
                . '$query): ' . var_export($path, true));
        }
        if (preg_match('/%(?![0-9a-fA-F]{2})/', $path)) {
            throw new ApiValueException('request() got a broken percent escape in the path: ' . var_export($path, true));
        }
        if (preg_match('/%(2f|5c|2e|3f|23|[01][0-9a-f]|7f)/i', $path)) {
            throw new ApiValueException("request() does not take an encoded '/', '\\', '.', '?', '#' or control character in the "
                . 'path: ' . var_export($path, true));
        }
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }
        return '/' . implode('/', $segments);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        return $value === false || $value === '' ? null : $value;
    }
}
