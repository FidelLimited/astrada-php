<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Client;
use Astrada\Exceptions\IdempotencyKeyInFlightException;
use Astrada\Exceptions\IdempotencyKeyReusedException;
use Astrada\Exceptions\ServerException;
use Astrada\Http\IdempotentRoutes;
use Astrada\Http\RouteTemplate;
use Astrada\Model;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Every create whose operation declares an Idempotency-Key header: sent with a key, retried under
 * that same key on a connection error, a timeout, 408, 429, 5xx and 409 IDEMPOTENCY_KEY_IN_FLIGHT.
 */
final class IdempotencyTest extends TestCase
{
    private const UUID4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    /** @return array<string, array{0: string, 1: string, 2: callable(Client, ?string): object}> */
    public static function creates(): array
    {
        $sub = Fake::SUBACCOUNT;
        return [
            'subaccounts.create' => ['POST', '/subaccounts', static fn (Client $c, ?string $key) => $c->subaccounts->create(
                ['name' => 'Northwind Travel', 'configurations' => ['VISA' => ['countries' => '*']]], idempotencyKey: $key)],
            'enrollmentLinks.create' => ['POST', '/enrollment-links', static fn (Client $c, ?string $key) => $c->enrollmentLinks->create(
                ['subaccountId' => $sub, 'kind' => 'cardholder'], idempotencyKey: $key)],
            'enrollmentLinks.createTeamLink' => ['POST', '/subaccounts/' . $sub . '/team-link',
                static fn (Client $c, ?string $key) => $c->enrollmentLinks->createTeamLink($sub, idempotencyKey: $key)],
            'networkBulkEnrollments.create' => ['POST', '/network-bulk-enrollments', static fn (Client $c, ?string $key) => $c->networkBulkEnrollments->create([
                'subaccountId' => $sub, 'network' => 'MASTERCARD', 'bin' => '55554444',
                'company' => ['legalName' => 'Northwind Travel Ltd'],
                'cardAdmin' => ['name' => 'Rosa Diaz', 'email' => 'rosa@northwind.example'],
                'outreach' => 'astrada', 'consent' => ['accepted' => true, 'version' => '2026-01'],
            ], idempotencyKey: $key)],
            'networkBulkEnrollments.createConfirmation' => ['POST', '/network-bulk-confirmations',
                static fn (Client $c, ?string $key) => $c->networkBulkEnrollments->createConfirmation([
                    'requestId' => '7d1f3a52-8c4e-4f7b-9a21-3e5b6c7d8e9f', 'subaccountId' => $sub, 'network' => 'MASTERCARD',
                    'bin' => '55554444', 'company' => ['legalName' => 'Northwind Travel Ltd'],
                    'cardAdmin' => ['name' => 'Rosa Diaz', 'email' => 'rosa@northwind.example'],
                ], idempotencyKey: $key)],
            'networkBulkFeeds.create' => ['POST', '/network-bulk-feeds', static fn (Client $c, ?string $key) => $c->networkBulkFeeds->create(
                ['network' => 'AMEX', 'networkReference' => 'NW-0001', 'subaccountId' => $sub], idempotencyKey: $key)],
            'webhooks.create' => ['POST', '/webhooks', static fn (Client $c, ?string $key) => $c->webhooks->create(
                ['url' => 'https://northwind.example/astrada', 'eventTypes' => ['transaction.created'], 'subaccountId' => $sub],
                idempotencyKey: $key)],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: callable(Client, ?string): object, 3: string}> */
    public static function createsAndFailures(): array
    {
        $cases = [];
        foreach (self::creates() as $name => $create) {
            foreach (['connection refused', 'read timeout', '408', '429', '500', '502', '503', '504', 'in flight'] as $failure) {
                $cases[$name . ' after ' . $failure] = [...$create, $failure];
            }
        }
        return $cases;
    }

    public function testEveryDeclaredCreateIsCovered(): void
    {
        $covered = [];
        foreach (self::creates() as [$method, $path]) {
            foreach (IdempotentRoutes::ROUTES['main'] as [$routeMethod, $template]) {
                if ($routeMethod === $method && RouteTemplate::matches($template, $path)) {
                    $covered[$template] = true;
                }
            }
        }
        self::assertCount(count(IdempotentRoutes::ROUTES['main']), $covered, 'a declared create has no test case');
        self::assertCount(7, IdempotentRoutes::ROUTES['main']);
    }

    /** @param callable(Client, ?string): object $create */
    #[DataProvider('createsAndFailures')]
    public function testRetriedUnderTheSameKey(string $method, string $path, callable $create, string $failure): void
    {
        $fake = new Fake([Fake::token(), self::failure($failure), self::failure($failure), Fake::json(201, ['id' => Fake::SUBACCOUNT])]);
        $create($fake->client, null);

        $api = $fake->apiRequests();
        self::assertCount(3, $api);
        $key = $api[0]->getHeaderLine('Idempotency-Key');
        self::assertMatchesRegularExpression(self::UUID4, $key);
        foreach ($api as $request) {
            self::assertSame($method, $request->getMethod());
            self::assertSame($path, $request->getUri()->getPath());
            self::assertSame($key, $request->getHeaderLine('Idempotency-Key'));
            self::assertSame($api[0]->getHeaderLine('x-correlation-id'), $request->getHeaderLine('x-correlation-id'));
            self::assertSame((string) $api[0]->getBody(), (string) $request->getBody());
        }
        self::assertSame($failure === 'in flight' ? [0.5, 1.0] : [0.0, 1.0], $fake->sleeps);
    }

    /** @param callable(Client, ?string): object $create */
    #[DataProvider('creates')]
    public function testTheCallersKeyIsSentOnEveryAttempt(string $method, string $path, callable $create): void
    {
        $fake = new Fake([Fake::token(), Fake::json(503), self::failure('in flight'), Fake::json(201, ['id' => Fake::SUBACCOUNT])]);
        $create($fake->client, 'order-1234-create');
        $keys = array_map(static fn (RequestInterface $r) => $r->getHeaderLine('Idempotency-Key'), $fake->apiRequests());
        self::assertSame(['order-1234-create', 'order-1234-create', 'order-1234-create'], $keys);
    }

    /** @param callable(Client, ?string): object $create */
    #[DataProvider('creates')]
    public function testInFlightAfterTheRetriesIsRaised(string $method, string $path, callable $create): void
    {
        $fake = new Fake([Fake::token(), self::failure('in flight'), self::failure('in flight'), self::failure('in flight')]);
        try {
            $create($fake->client, null);
            self::fail('expected IdempotencyKeyInFlightException');
        } catch (IdempotencyKeyInFlightException $e) {
            self::assertSame(409, $e->getStatus());
            self::assertSame('IDEMPOTENCY_KEY_IN_FLIGHT', $e->getErrorCode());
        }
        self::assertCount(3, $fake->apiRequests());
        self::assertSame([0.5, 1.0], $fake->sleeps);
    }

    /** @param callable(Client, ?string): object $create */
    #[DataProvider('creates')]
    public function testAReusedKeyIsNeverRetried(string $method, string $path, callable $create): void
    {
        $fake = new Fake([Fake::token(), Fake::json(422, ['title' => 'Unprocessable', 'code' => 'IDEMPOTENCY_KEY_REUSED'])]);
        $this->expectException(IdempotencyKeyReusedException::class);
        try {
            $create($fake->client, 'k');
        } finally {
            self::assertCount(1, $fake->apiRequests());
        }
    }

    public function testInFlightHonoursRetryAfter(): void
    {
        $fake = new Fake([Fake::token(), self::failure('in flight', ['Retry-After' => '2']), Fake::json(201, ['id' => Fake::SUBACCOUNT])]);
        self::creates()['webhooks.create'][2]($fake->client, null);
        self::assertSame([2.0], $fake->sleeps);
    }

    public function testInFlightRetryAfterGetsUpToAQuarterMoreAtRandom(): void
    {
        $fake = new Fake([Fake::token(), self::failure('in flight', ['Retry-After' => '2']), Fake::json(201, ['id' => Fake::SUBACCOUNT])], ['random' => static fn (): float => 0.5]);
        self::creates()['webhooks.create'][2]($fake->client, null);
        self::assertSame([2.25], $fake->sleeps);

        // Without Retry-After the in-flight backoff is unchanged.
        $fake = new Fake([Fake::token(), self::failure('in flight'), Fake::json(201, ['id' => Fake::SUBACCOUNT])], ['random' => static fn (): float => 0.9]);
        self::creates()['webhooks.create'][2]($fake->client, null);
        self::assertSame([0.5], $fake->sleeps);
    }

    public function testInFlightDrawsARandomValueOnlyForRetryAfter(): void
    {
        $draws = 0;
        $random = static function () use (&$draws): float {
            $draws++;
            return 0.5;
        };
        $fake = new Fake([Fake::token(), self::failure('in flight'), self::failure('in flight'), Fake::json(201, ['id' => Fake::SUBACCOUNT])], ['random' => $random]);
        self::creates()['webhooks.create'][2]($fake->client, null);
        self::assertSame([0.5, 1.0], $fake->sleeps);
        self::assertSame(0, $draws);
    }

    public function testInFlightSixtySecondCapIsCheckedBeforeTheJitter(): void
    {
        $fake = new Fake([Fake::token(), self::failure('in flight', ['Retry-After' => '60']), Fake::json(201, ['id' => Fake::SUBACCOUNT])], ['random' => static fn (): float => 0.5]);
        self::creates()['webhooks.create'][2]($fake->client, null);
        self::assertSame([67.5], $fake->sleeps);
    }

    public function testInFlightWithALongRetryAfterIsRaisedAtOnce(): void
    {
        $fake = new Fake([Fake::token(), self::failure('in flight', ['Retry-After' => '61'])]);
        $this->expectException(IdempotencyKeyInFlightException::class);
        try {
            self::creates()['webhooks.create'][2]($fake->client, null);
        } finally {
            self::assertCount(1, $fake->apiRequests());
        }
    }

    public function testInFlightResendsCarryTheirOwnRetries(): void
    {
        // 500, then 409 in flight (a 409 is not retried by the normal rules), wait, 500, 201.
        $fake = new Fake([Fake::token(), Fake::json(500), self::failure('in flight'), Fake::json(500), Fake::json(201, ['id' => Fake::SUBACCOUNT])]);
        self::creates()['subaccounts.create'][2]($fake->client, null);
        $keys = array_unique(array_map(static fn (RequestInterface $r) => $r->getHeaderLine('Idempotency-Key'), $fake->apiRequests()));
        self::assertCount(4, $fake->apiRequests());
        self::assertCount(1, $keys);
        self::assertSame([0.0, 0.5, 0.0], $fake->sleeps);
    }

    public function testRetriesZeroSendsOnce(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(503)], ['retries' => 0]);
        $this->expectException(ServerException::class);
        try {
            self::creates()['subaccounts.create'][2]($fake->client, null);
        } finally {
            self::assertCount(1, $fake->apiRequests());
        }
    }

    public function testACreateThatDeclaresNoKeyIsNeverSentTwice(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(500)]);
        try {
            $fake->client->bankLinks->create(['id' => 'bl_northwind_1', 'subaccountId' => Fake::SUBACCOUNT]);
            self::fail('expected ServerException');
        } catch (ServerException) {
        }
        self::assertCount(1, $fake->apiRequests());
        self::assertFalse($fake->apiRequests()[0]->hasHeader('Idempotency-Key'));
    }

    public function testAKeyOnACreateThatDeclaresNoneOnlyAddsTheHeader(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(500)]);
        try {
            $fake->client->bankLinks->create(['id' => 'bl_northwind_1', 'subaccountId' => Fake::SUBACCOUNT], idempotencyKey: 'mine');
        } catch (ServerException) {
        }
        self::assertCount(1, $fake->apiRequests());
        self::assertSame('mine', $fake->apiRequests()[0]->getHeaderLine('Idempotency-Key'));
    }

    public function testReplayedAnswerIsVisible(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(201, ['id' => Fake::SUBACCOUNT], ['Idempotent-Replayed' => 'true', 'x-amzn-requestid' => 'req-9'])]);
        $result = self::creates()['webhooks.create'][2]($fake->client, 'k');
        self::assertInstanceOf(Model\WebhookCreateResult::class, $result);
        self::assertTrue($fake->client->lastResponse()?->idempotentReplayed());
        self::assertSame('req-9', $fake->client->lastResponse()?->requestId());
    }

    /** @param array<string, string> $headers */
    private static function failure(string $kind, array $headers = []): mixed
    {
        $request = new Request('POST', 'https://api.sandbox.astrada.co/x');
        return match ($kind) {
            'connection refused' => new ConnectException('Failed to connect: Connection refused', $request, null, ['errno' => 7]),
            'read timeout' => new ConnectException('Operation timed out after 60000 milliseconds', $request, null,
                ['errno' => 28, 'request_size' => 512]),
            'in flight' => Fake::json(409, ['title' => 'Conflict', 'code' => 'IDEMPOTENCY_KEY_IN_FLIGHT'], $headers),
            default => new Response((int) $kind, $headers),
        };
    }
}
