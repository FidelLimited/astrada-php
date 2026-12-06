<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\BrowserTokenForEnrollment\SdkClient;
use Astrada\Examples\BrowserTokenForEnrollment\Sessions;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

use function Astrada\Examples\BrowserTokenForEnrollment\allowedScopesFor;
use function Astrada\Examples\BrowserTokenForEnrollment\sdkTokenRoute;

use const Astrada\Examples\BrowserTokenForEnrollment\ALLOWED_SCOPES;

require_once Cookbook::EXAMPLES . '/04-browser-token-for-enrollment.php';

/** examples/04-browser-token-for-enrollment.php: the same cases as the other SDKs' recipe tests. */
final class Recipe04BrowserTokenForEnrollmentTest extends TestCase
{
    public function testOnlyASignedInOwnerGetsATokenMintedWithTheSdkClient(): void
    {
        $api = new MockApi([], implode(' ', ALLOWED_SCOPES));
        $sdkClient = new SdkClient('sdk-client', 'sdk-secret', ALLOWED_SCOPES);
        $ask = static fn (string $subaccountId, ?string $cookie = null): ResponseInterface =>
            sdkTokenRoute($api->client, $sdkClient, new TestSessions(), self::request($subaccountId, $cookie));

        self::assertSame(401, $ask(Cookbook::SUBACCOUNT)->getStatusCode()); // not signed in
        self::assertSame(403, $ask(Cookbook::OTHER_SUBACCOUNT, 'session=ada')->getStatusCode()); // not hers
        self::assertSame([], $api->logins, 'no token is minted for a refused caller');
        $answer = $ask(Cookbook::SUBACCOUNT, 'session=ada');
        self::assertSame(200, $answer->getStatusCode());
        self::assertSame('no-store', $answer->getHeaderLine('Cache-Control'));
        self::assertStringStartsWith('text/plain', $answer->getHeaderLine('Content-Type'));
        self::assertSame('token-for-sdk-client-1', (string) $answer->getBody());
        self::assertSame('token-for-sdk-client-2', (string) $ask(Cookbook::SUBACCOUNT, 'session=ada')->getBody());
        self::assertSame(404, sdkTokenRoute($api->client, $sdkClient, new TestSessions(),
            (new ServerRequest('GET', 'http://127.0.0.1/elsewhere'))->withHeader('Cookie', 'session=ada'))->getStatusCode());
        // Two logins, both as the SDK client; the backend client never logged in, so its token never left.
        self::assertSame(['sdk-client', 'sdk-client'], $api->logins);
        self::assertSame([], $api->calls);
    }

    public function testAnSdkClientWithAnExtraScopeGets502AndNoToken(): void
    {
        $api = new MockApi([], implode(' ', [...ALLOWED_SCOPES, 'banking:admin']));
        $sdkClient = new SdkClient('sdk-client', 'sdk-secret', ALLOWED_SCOPES);
        [$answer, $log] = self::logged(static fn (): ResponseInterface =>
            sdkTokenRoute($api->client, $sdkClient, new TestSessions(), self::request(Cookbook::SUBACCOUNT, 'session=ada')));
        self::assertSame(502, $answer->getStatusCode());
        self::assertSame('', (string) $answer->getBody());
        self::assertSame(['sdk-client'], $api->logins);
        self::assertStringContainsString('banking:admin', $log);
    }

    public function testTheBackendClientInProductionIs502BeforeAnyLogin(): void
    {
        $api = new MockApi(['environment' => 'production'], implode(' ', ALLOWED_SCOPES));
        $wrong = new SdkClient('backend-client', 'backend-secret', ALLOWED_SCOPES);
        [$answer] = self::logged(static fn (): ResponseInterface =>
            sdkTokenRoute($api->client, $wrong, new TestSessions(), self::request(Cookbook::SUBACCOUNT, 'session=ada')));
        self::assertSame(502, $answer->getStatusCode());
        self::assertSame([], $api->logins);
    }

    public function testAllowedScopesFor(): void
    {
        self::assertNull(allowedScopesFor('sandbox', true));
        self::assertSame(ALLOWED_SCOPES, allowedScopesFor('sandbox', false));
        self::assertSame(ALLOWED_SCOPES, allowedScopesFor('production', true));
        self::assertNotContains('banking:admin', ALLOWED_SCOPES);
        self::assertNotContains('webhooks:write', ALLOWED_SCOPES);
    }

    private static function request(string $subaccountId, ?string $cookie): ServerRequestInterface
    {
        $request = (new ServerRequest('GET', 'http://127.0.0.1/your-backend/astrada-sdk-token?subaccountId=' . rawurlencode($subaccountId)))
            ->withQueryParams(['subaccountId' => $subaccountId]);
        return $cookie === null ? $request : $request->withHeader('Cookie', $cookie);
    }

    /**
     * Runs $call with error_log going to a file. Returns what $call returned and what was logged.
     *
     * @template T
     * @param callable(): T $call
     * @return array{0: T, 1: string}
     */
    private static function logged(callable $call): array
    {
        $log = (string) tempnam(sys_get_temp_dir(), 'cookbook-log');
        $previous = ini_set('error_log', $log);
        try {
            $result = $call();
        } finally {
            ini_set('error_log', (string) $previous);
        }
        $text = (string) file_get_contents($log);
        unlink($log);
        return [$result, $text];
    }
}

final class TestSessions implements Sessions
{
    public function userOf(ServerRequestInterface $request): ?string
    {
        return $request->getHeaderLine('Cookie') === 'session=ada' ? 'ada' : null;
    }

    public function owns(string $userId, string $subaccountId): bool
    {
        return $userId === 'ada' && $subaccountId === Cookbook::SUBACCOUNT;
    }
}
