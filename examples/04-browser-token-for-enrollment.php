<?php

/*
 * Recipe 4: give the browser enrollment SDK a token for one signed-in user's subaccount.
 *
 * The Unified Enrollment SDK v2 in your page asks your backend for a token (its getAccessToken
 * option). This is that backend route. It:
 * - answers only a signed-in user, and only for a subaccount that user owns in your database;
 * - mints a new token each time with your SDK client: the separate client id and secret Astrada
 *   gives you for the browser. Never hand the browser a token of your backend API client: that
 *   token carries every scope your backend holds, writes included;
 * - refuses to return a token that carries a scope outside ALLOWED_SCOPES;
 * - answers the token as plain text, with Cache-Control: no-store.
 *
 * Know what the token can do: it is not tied to one subaccount. For its few minutes it works on
 * every subaccount of your account, within the SDK client's scopes. The check that the user owns
 * the subaccount happens here, on your server, and a user who copies the token can call the API
 * with it until it expires. When one subaccount must be the limit, send an enrollment link
 * instead ($client->enrollmentLinks->create()), which opens one subaccount only.
 *
 * Your page (not run here):
 *
 *   UnifiedEnrollmentSdk.open({
 *     subaccountId,                 // the same id the page sends below
 *     companyName: 'Northwind Travel',
 *     getAccessToken: async () => {
 *       const response = await fetch('/your-backend/astrada-sdk-token?subaccountId=' + encodeURIComponent(subaccountId));
 *       if (!response.ok) throw new Error('the token route answered ' + response.status);
 *       return response.text();
 *     },
 *     persona: 'cardholder',
 *   });
 *
 * Scopes: the SDK client needs the browser's scopes only (ALLOWED_SCOPES below). The backend
 * client needs none for this route.
 * Environment: sandbox or production. Self sign-up sandbox accounts have one client for both
 * uses, so there leave ALLOWED_SCOPES out (see allowedScopesFor below); never in production.
 *
 * Run it:  php examples/04-browser-token-for-enrollment.php
 *          (starts PHP's built-in web server with this file answering every request; in your app,
 *          call sdkTokenRoute() from your route)
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (your backend client),
 *          ASTRADA_SDK_CLIENT_ID, ASTRADA_SDK_CLIENT_SECRET (your SDK client),
 *          ASTRADA_ENVIRONMENT (sandbox or production, default sandbox), PORT (default 3000),
 *          and ASTRADA_SELF_SIGNUP_SANDBOX=true only on a self sign-up sandbox account.
 */

declare(strict_types=1);

namespace Astrada\Examples\BrowserTokenForEnrollment;

use Astrada\Client;
use Astrada\Exceptions\UnexpectedScopesException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

// cookbook:start inputs
/**
 * The scopes the browser calls need: card enrollment and bank sign-in. Drop the two banking
 * scopes if you do not offer bank sign-in, and ask Astrada to remove any scope your SDK client
 * holds beyond this list. Never banking:admin or webhooks:write.
 */
const ALLOWED_SCOPES = [
    'subaccounts:read',
    'card-subscriptions:read',
    'card-subscriptions:create',
    'card-subscriptions:write', // only until Astrada has switched your SDK client to :create
    'card-verifications:read',
    'card-verifications:write',
    'enrollment-methods:write',
    'network-bulk-enrollments:write',
    'banking:read',
    'banking:write',
];

/** Your login and your table of who owns which subaccount. */
interface Sessions
{
    /** The signed-in user of this request, or null. */
    public function userOf(ServerRequestInterface $request): ?string;

    /** True when your database says this user may use this subaccount. */
    public function owns(string $userId, string $subaccountId): bool;
}

/** The SDK client's credentials, and the scopes its token may carry (null: not checked). */
final class SdkClient
{
    /** @param list<string>|null $allowedScopes */
    public function __construct(
        public readonly string $clientId,
        #[\SensitiveParameter] public readonly string $clientSecret,
        public readonly ?array $allowedScopes,
    ) {
    }
}

// cookbook:end inputs
// cookbook:start token-route
/** The token route, GET /your-backend/astrada-sdk-token?subaccountId=... */
function sdkTokenRoute(Client $client, SdkClient $sdkClient, Sessions $sessions, ServerRequestInterface $request): ResponseInterface
{
    if ($request->getUri()->getPath() !== '/your-backend/astrada-sdk-token') {
        return new Response(404);
    }
    try {
        $userId = $sessions->userOf($request);
        if ($userId === null) {
            return new Response(401);
        }
        $subaccountId = $request->getQueryParams()['subaccountId'] ?? '';
        if (!is_string($subaccountId) || $subaccountId === '' || !$sessions->owns($userId, $subaccountId)) {
            return new Response(403);
        }
        // A new token on every call: the browser SDK asks again after a 401, and a cached token
        // would be the one Astrada just refused.
        $token = $client->mintSdkAccessToken($sdkClient->clientId, $sdkClient->clientSecret, $sdkClient->allowedScopes);
        return new Response(200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store'], $token);
    } catch (UnexpectedScopesException $error) {
        // The SDK client holds a scope the browser must not get. Nothing was handed out.
        error_log('SDK client has extra scopes; ask Astrada to remove them: ' . $error->getMessage());
        return new Response(502);
    } catch (\Throwable $error) {
        error_log('could not mint the SDK token: ' . get_class($error) . ': ' . $error->getMessage());
        return new Response(502);
    }
}
// cookbook:end token-route

// cookbook:start scopes-for-environment
/**
 * The scopes to check: all of ALLOWED_SCOPES, except on a self sign-up sandbox account.
 *
 * @return list<string>|null
 */
function allowedScopesFor(string $environment, bool $selfSignUpSandbox): ?array
{
    if ($environment === 'sandbox' && $selfSignUpSandbox) {
        return null;
    }
    return ALLOWED_SCOPES;
}
// cookbook:end scopes-for-environment

/**
 * Replace with your own login and ownership table. Until you do, this refuses everyone, so the
 * route never hands a token to an anonymous caller.
 */
final class NobodySessions implements Sessions
{
    public function userOf(ServerRequestInterface $request): ?string
    {
        return null;
    }

    public function owns(string $userId, string $subaccountId): bool
    {
        return false;
    }
}

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function requireEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        stop('Set ' . $name);
    }
    return $value;
}

function main(): void
{
    $environment = getenv('ASTRADA_ENVIRONMENT') ?: 'sandbox';
    if (!in_array($environment, ['sandbox', 'production'], true)) {
        stop('ASTRADA_ENVIRONMENT must be sandbox or production');
    }
    if (PHP_SAPI !== 'cli-server') {
        $port = (int) (getenv('PORT') ?: '3000');
        echo 'Token route on http://localhost:' . $port . "/your-backend/astrada-sdk-token\n";
        passthru(escapeshellarg(PHP_BINARY) . ' -S ' . escapeshellarg('0.0.0.0:' . $port) . ' ' . escapeshellarg(__FILE__));
        return;
    }
    // One request, from PHP's built-in server.
    // Reads ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and ASTRADA_CLIENT_SECRET.
    $client = new Client(environment: $environment);
    $sdkClient = new SdkClient(
        requireEnv('ASTRADA_SDK_CLIENT_ID'),
        requireEnv('ASTRADA_SDK_CLIENT_SECRET'),
        allowedScopesFor($environment, getenv('ASTRADA_SELF_SIGNUP_SANDBOX') === 'true'),
    );
    $response = sdkTokenRoute($client, $sdkClient, new NobodySessions(), ServerRequest::fromGlobals());
    http_response_code($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        header($name . ': ' . implode(', ', $values));
    }
    echo $response->getBody();
}

// Run directly (php examples/04-browser-token-for-enrollment.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
