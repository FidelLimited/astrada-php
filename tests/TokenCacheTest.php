<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Auth\AuthenticationClient;
use Astrada\Http\Sender;
use Astrada\Tests\Support\ArrayCache;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Handler\MockHandler;
use PHPUnit\Framework\TestCase;

/** The PSR-16 token cache, and the expiry margin of short-lived tokens. */
final class TokenCacheTest extends TestCase
{
    public function testANewClientReusesTheCachedToken(): void
    {
        $cache = new ArrayCache();
        $first = new Fake([Fake::token('cached'), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        $first->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(1, $first->tokenRequests());
        self::assertSame(1, $cache->sets);

        // The next PHP-FPM request: a new Client, the same cache. No sign-in.
        $second = new Fake([Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        $second->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(0, $second->tokenRequests());
        self::assertSame('Bearer cached', $second->apiRequests()[0]->getHeaderLine('Authorization'));
    }

    public function testTheKeyIsPerBaseUrlAccountAndClient(): void
    {
        $cache = new ArrayCache();
        $first = new Fake([Fake::token('a'), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        $first->client->subaccounts->get(Fake::SUBACCOUNT);
        // Another client id: a miss, so it signs in.
        $other = new Fake([Fake::token('b'), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache, 'clientId' => 'other-client']);
        $other->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(1, $other->tokenRequests());
        // Production: another base URL, another miss.
        $production = new Fake([Fake::token('c'), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache, 'environment' => 'production']);
        $production->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(1, $production->tokenRequests());
        self::assertCount(3, $cache->items);
        self::assertMatchesRegularExpression('/^astrada\.token\.[0-9a-f]{64}$/', (string) array_key_first($cache->items));
    }

    public function testAnExpiredCachedTokenIsAMiss(): void
    {
        $now = 1000.0;
        $clock = static function () use (&$now): float {
            return $now;
        };
        $cache = new ArrayCache();
        $mock = new MockHandler([Fake::token('first', 300), Fake::token('second', 300)]);
        $sender = new Sender($mock, static function (float $s): void {});
        $make = static fn () => new AuthenticationClient(Fake::ACCOUNT, 'id', 'secret', 'https://x.test', $sender, null, null, $clock, $cache);

        self::assertSame('Bearer first', $make()->getAccessToken());
        $now += 269;
        $cache->now += 269;
        self::assertSame('Bearer first', $make()->getAccessToken(), 'still valid in the cache');
        $now += 1;
        self::assertSame('Bearer second', $make()->getAccessToken(), '30 s before expiry is a miss');
    }

    public function testA401ForgetsTheCachedToken(): void
    {
        $cache = new ArrayCache();
        // The second sign-in fails, so only the delete can have removed the refused token.
        $fake = new Fake([Fake::token('revoked'), Fake::json(401), Fake::json(503), Fake::json(503), Fake::json(503)], ['tokenCache' => $cache]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected ServerException');
        } catch (\Astrada\Exceptions\ServerException) {
        }
        self::assertSame(1, $cache->deletes);
        self::assertSame([], $cache->items);
    }

    public function testAStaleWorkersA401DoesNotDeleteANewerToken(): void
    {
        $cache = new ArrayCache();
        $make = static function (array $answers) use ($cache): AuthenticationClient {
            return new AuthenticationClient(Fake::ACCOUNT, 'id', 'secret', 'https://x.test',
                new Sender(new MockHandler($answers), static function (float $s): void {}), null, null,
                static fn (): float => $cache->now, $cache);
        };
        $first = $make([Fake::token('old')]);
        self::assertSame('Bearer old', $first->getAccessToken());
        // Worker B read "old" from the cache too.
        $stale = $make([]);
        self::assertSame('Bearer old', $stale->getAccessToken());
        // Worker A gets a 401, signs in again and stores "fresh".
        $workerA = $make([Fake::token('fresh')]);
        self::assertSame('Bearer old', $workerA->getAccessToken());
        self::assertTrue($workerA->invalidate('Bearer old'));
        self::assertSame('Bearer fresh', $workerA->getAccessToken());
        // Worker B's 401 on "old" now leaves "fresh" in place.
        self::assertTrue($stale->invalidate('Bearer old'));
        self::assertSame(1, $cache->deletes);
        self::assertSame('Bearer fresh', $make([])->getAccessToken());
    }

    public function testAnotherSecretMissesTheCache(): void
    {
        $cache = new ArrayCache();
        $first = new Fake([Fake::token('right'), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        $first->client->subaccounts->get(Fake::SUBACCOUNT);
        // The same id with a rotated or wrong secret has to sign in, and is refused there.
        $wrong = new Fake([Fake::json(401, ['error' => 'invalid_client'])], ['tokenCache' => $cache, 'clientSecret' => 'wrong-secret']);
        try {
            $wrong->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected AuthenticationException');
        } catch (\Astrada\Exceptions\AuthenticationException) {
        }
        self::assertSame(1, $wrong->tokenRequests());
        self::assertSame([], $wrong->apiRequests());
    }

    public function testClearCacheWipesTheSharedEntry(): void
    {
        $cache = new ArrayCache();
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        $fake->client->auth?->clearCache();
        self::assertSame([], $cache->items);
    }

    public function testABrokenCacheIsIgnored(): void
    {
        $cache = new ArrayCache();
        $cache->broken = true;
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())], ['tokenCache' => $cache]);
        self::assertSame(Fake::SUBACCOUNT, $fake->client->subaccounts->get(Fake::SUBACCOUNT)->getId());
    }

    public function testAShortLivedTokenIsUsedForHalfItsLifetime(): void
    {
        $now = 0.0;
        $mock = new MockHandler([Fake::token('short', 20), Fake::token('next', 20)]);
        $auth = new AuthenticationClient(Fake::ACCOUNT, 'id', 'secret', 'https://x.test',
            new Sender($mock, static function (float $s): void {}), null, null, static function () use (&$now): float {
                return $now;
            });
        self::assertSame('Bearer short', $auth->getAccessToken());
        $now = 9.0;
        self::assertSame('Bearer short', $auth->getAccessToken());
        $now = 10.0;
        self::assertSame('Bearer next', $auth->getAccessToken());
    }
}
