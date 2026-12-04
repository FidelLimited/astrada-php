<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Auth\AuthenticationClient;
use Astrada\Client;
use Astrada\Exceptions\ApiException;
use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\AstradaConnectionException;
use Astrada\Exceptions\AuthenticationException;
use Astrada\Exceptions\NotFoundException;
use Astrada\Exceptions\RateLimitException;
use Astrada\Exceptions\ServerException;
use Astrada\Exceptions\UnauthorizedException;
use Astrada\Exceptions\UnexpectedScopesException;
use Astrada\Http\Sender;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function testSignsInOnceAndReusesTheToken(): void
    {
        $fake = new Fake([
            Fake::token('token-1'),
            Fake::json(200, Fake::subaccount()),
            Fake::json(200, Fake::subaccount()),
        ]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);

        $requests = $fake->requests();
        self::assertCount(3, $requests);
        $login = $requests[0];
        self::assertSame('POST', $login->getMethod());
        self::assertSame(
            'https://api.sandbox.astrada.co/auth/realms/' . Fake::ACCOUNT . '/protocol/openid-connect/token',
            (string) $login->getUri(),
        );
        self::assertSame('application/x-www-form-urlencoded', $login->getHeaderLine('Content-Type'));
        parse_str((string) $login->getBody(), $form);
        self::assertSame(['client_id' => 'client-id', 'client_secret' => 'client-secret', 'grant_type' => 'client_credentials'], $form);
        self::assertSame('Bearer token-1', $requests[1]->getHeaderLine('Authorization'));
        self::assertSame('Bearer token-1', $requests[2]->getHeaderLine('Authorization'));
        self::assertSame(1, $fake->tokenRequests());
    }

    public function testProductionUsesTheProductionHost(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())], ['environment' => 'production']);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame('api.astrada.co', $fake->requests()[0]->getUri()->getHost());
        self::assertSame('https://api.astrada.co/subaccounts/' . Fake::SUBACCOUNT, (string) $fake->requests()[1]->getUri());
    }

    public function testTokenIsRequestedAgainThirtySecondsBeforeItExpires(): void
    {
        $now = 1000.0;
        $mock = new MockHandler([Fake::token('a', 300), Fake::token('b', 300)]);
        $auth = new AuthenticationClient(Fake::ACCOUNT, 'id', 'secret', 'https://api.sandbox.astrada.co',
            new Sender($mock, static function (float $s): void {}), null, null, static function () use (&$now): float {
                return $now;
            });
        self::assertSame('Bearer a', $auth->getAccessToken());
        $now += 269;
        self::assertSame('Bearer a', $auth->getAccessToken());
        $now += 1;
        self::assertSame('Bearer b', $auth->getAccessToken());
    }

    public function testMissingExpiresInMeansFiveMinutes(): void
    {
        $now = 0.0;
        $mock = new MockHandler([Fake::json(200, ['access_token' => 'a']), Fake::token('b')]);
        $auth = new AuthenticationClient(Fake::ACCOUNT, 'id', 'secret', 'https://x.test',
            new Sender($mock, static function (float $s): void {}), null, null, static function () use (&$now): float {
                return $now;
            });
        self::assertSame('Bearer a', $auth->getAccessToken());
        $now = 269.0;
        self::assertSame('Bearer a', $auth->getAccessToken());
        $now = 270.0;
        self::assertSame('Bearer b', $auth->getAccessToken());
    }

    public function testRefusedCredentialsRaiseAuthenticationErrorWithTheTokenEndpointsMessage(): void
    {
        $fake = new Fake([Fake::json(401, ['error' => 'invalid_client', 'error_description' => 'Invalid client credentials'])]);
        try {
            $fake->client->subaccounts->list();
            self::fail('expected AuthenticationException');
        } catch (AuthenticationException $e) {
            self::assertNotInstanceOf(UnauthorizedException::class, $e);
            self::assertSame(401, $e->getStatus());
            self::assertSame('invalid_client', $e->getErrorCode());
            self::assertSame('Invalid client credentials', $e->getDetail());
            self::assertStringContainsString('Login failed (401): Invalid client credentials.', $e->getMessage());
            self::assertStringContainsString('sandbox and production credentials are separate', $e->getMessage());
        }
        self::assertCount(1, $fake->requests(), 'the API call is never sent without a token');
    }

    public function testUnknownAccountIsNotFound(): void
    {
        $fake = new Fake([Fake::json(404, ['error' => 'Realm does not exist'])]);
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Check accountId');
        $fake->client->subaccounts->list();
    }

    public function testSignInRateLimitIsRetriedThenRaised(): void
    {
        $fake = new Fake([Fake::json(429), Fake::json(429), Fake::json(429)]);
        try {
            $fake->client->subaccounts->list();
            self::fail('expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertStringContainsString('this is not a credentials problem', $e->getMessage());
        }
        self::assertSame(3, $fake->tokenRequests());
        self::assertSame([0.0, 1.0], $fake->sleeps);
    }

    public function testSignInServerErrorThenSuccess(): void
    {
        $fake = new Fake([Fake::json(503), Fake::token(), Fake::json(200, ['_embedded' => ['subaccounts' => []], '_links' => []])]);
        $page = $fake->client->subaccounts->list();
        self::assertSame([], $page->items);
        self::assertSame(2, $fake->tokenRequests());
    }

    public function testSignInServerErrorAfterRetries(): void
    {
        $fake = new Fake([Fake::json(500), Fake::json(500), Fake::json(500)]);
        $this->expectException(ServerException::class);
        $fake->client->subaccounts->list();
    }

    public function testSignInConnectionFailure(): void
    {
        $request = new Request('POST', 'https://api.sandbox.astrada.co/auth');
        $fake = new Fake([
            new ConnectException('Connection refused', $request),
            new ConnectException('Connection refused', $request),
            new ConnectException('Connection refused', $request),
        ]);
        $this->expectException(AstradaConnectionException::class);
        $this->expectExceptionMessage('Could not reach the Astrada login at https://api.sandbox.astrada.co');
        $fake->client->subaccounts->list();
    }

    public function testSignInRedirectIsNeverFollowed(): void
    {
        $fake = new Fake([new Response(302, ['Location' => 'https://evil.test/collect?token=abc'])]);
        try {
            $fake->client->subaccounts->list();
            self::fail('expected ApiException');
        } catch (ApiException $e) {
            self::assertSame(302, $e->getStatus());
            self::assertStringContainsString('redirect to https://evil.test.', $e->getMessage());
            self::assertStringNotContainsString('token=abc', $e->getMessage());
            self::assertArrayNotHasKey('Location', $e->getHeaders());
        }
        self::assertCount(1, $fake->requests());
    }

    public function testA401SignsInAgainAndResendsOnce(): void
    {
        $fake = new Fake([
            Fake::token('old'),
            Fake::json(401, ['title' => 'Unauthorized']),
            Fake::token('new'),
            Fake::json(200, Fake::subaccount()),
        ]);
        $subaccount = $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(Fake::SUBACCOUNT, $subaccount->getId());
        $api = $fake->apiRequests();
        self::assertSame('Bearer old', $api[0]->getHeaderLine('Authorization'));
        self::assertSame('Bearer new', $api[1]->getHeaderLine('Authorization'));
        self::assertSame($api[0]->getHeaderLine('x-correlation-id'), $api[1]->getHeaderLine('x-correlation-id'));
    }

    public function testASecond401IsRaised(): void
    {
        $fake = new Fake([
            Fake::token('old'),
            Fake::json(401, ['title' => 'Unauthorized']),
            Fake::token('new'),
            Fake::json(401, ['title' => 'Unauthorized', 'detail' => 'Token revoked']),
        ]);
        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessage('(401) Unauthorized: Token revoked');
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
    }

    public function testAccessTokenIsSentAsGivenAndNeverRefreshed(): void
    {
        $fake = new Fake([Fake::json(401, ['title' => 'Unauthorized'])], [
            'accountId' => null, 'clientId' => null, 'clientSecret' => null, 'accessToken' => 'mine',
        ]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected UnauthorizedException');
        } catch (UnauthorizedException) {
        }
        self::assertCount(1, $fake->requests());
        self::assertSame('Bearer mine', $fake->requests()[0]->getHeaderLine('Authorization'));
    }

    public function testMissingCredentialsAreNamed(): void
    {
        foreach (['ASTRADA_ACCOUNT_ID', 'ASTRADA_CLIENT_ID', 'ASTRADA_CLIENT_SECRET'] as $name) {
            putenv($name);
        }
        $this->expectException(ApiValueException::class);
        $this->expectExceptionMessage('Missing clientId, clientSecret');
        new Client(environment: 'sandbox', accountId: 'a');
    }

    public function testCredentialsFromTheEnvironment(): void
    {
        putenv('ASTRADA_ACCOUNT_ID=' . Fake::ACCOUNT);
        putenv('ASTRADA_CLIENT_ID=env-id');
        putenv('ASTRADA_CLIENT_SECRET=env-secret');
        try {
            $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())], [
                'accountId' => null, 'clientId' => null, 'clientSecret' => null,
            ]);
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            parse_str((string) $fake->requests()[0]->getBody(), $form);
            self::assertSame('env-id', $form['client_id']);
        } finally {
            putenv('ASTRADA_ACCOUNT_ID');
            putenv('ASTRADA_CLIENT_ID');
            putenv('ASTRADA_CLIENT_SECRET');
        }
    }

    public function testEnvironmentIsRequiredToBeSandboxOrProduction(): void
    {
        $this->expectException(ApiValueException::class);
        new Client(environment: 'staging', accountId: 'a', clientId: 'b', clientSecret: 'c');
    }

    public function testPlainHttpAstradaBaseUrlIsRefused(): void
    {
        $this->expectException(ApiValueException::class);
        $this->expectExceptionMessage('Astrada hosts need https');
        new Client(environment: 'sandbox', accountId: 'a', clientId: 'b', clientSecret: 'c', baseUrl: 'http://api.sandbox.astrada.co');
    }

    public function testMintSdkAccessTokenChecksScopes(): void
    {
        $fake = new Fake([Fake::token('sdk-token', 300, 'cards:enroll subaccounts:read')], ['environment' => 'production']);
        self::assertSame('sdk-token', $fake->client->mintSdkAccessToken('sdk-client', 'sdk-secret', ['cards:enroll', 'subaccounts:read']));

        $fake = new Fake([Fake::token('sdk-token', 300, 'cards:enroll banking:admin')], ['environment' => 'production']);
        try {
            $fake->client->mintSdkAccessToken('sdk-client', 'sdk-secret', ['cards:enroll']);
            self::fail('expected UnexpectedScopesException');
        } catch (UnexpectedScopesException $e) {
            self::assertSame(['banking:admin'], $e->getExtraScopes());
        }
    }

    public function testMintSdkAccessTokenRefusesTheBackendClientOutsideTheSandbox(): void
    {
        $fake = new Fake([], ['environment' => 'production']);
        $this->expectException(ApiValueException::class);
        $fake->client->mintSdkAccessToken('client-id', 'other');
    }
}
