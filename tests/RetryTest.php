<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\AstradaConnectionException;
use Astrada\Exceptions\AstradaTimeoutException;
use Astrada\Exceptions\RateLimitException;
use Astrada\Exceptions\ServerException;
use Astrada\Http\RetryPolicy;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The retry rules of the Python SDK (urllib3's Retry with its settings). */
final class RetryTest extends TestCase
{
    /** @return array<string, array{0: int}> */
    public static function retriedStatuses(): array
    {
        return ['408' => [408], '429' => [429], '500' => [500], '502' => [502], '503' => [503], '504' => [504]];
    }

    #[DataProvider('retriedStatuses')]
    public function testGetIsRetriedOnStatus(int $status): void
    {
        $fake = new Fake([Fake::token(), new Response($status), new Response($status), Fake::json(200, Fake::subaccount())]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertCount(3, $fake->apiRequests());
        self::assertSame([0.0, 1.0], $fake->sleeps);
        $ids = array_unique(array_map(static fn ($r) => $r->getHeaderLine('x-correlation-id'), $fake->apiRequests()));
        self::assertCount(1, $ids, 'one x-correlation-id on every retry of a call');
    }

    public function testBackoffDoublesUpToEightSeconds(): void
    {
        $queue = [Fake::token()];
        for ($i = 0; $i < 6; $i++) {
            $queue[] = new Response(500);
        }
        $queue[] = Fake::json(200, Fake::subaccount());
        $fake = new Fake($queue, ['retries' => 6]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([0.0, 1.0, 2.0, 4.0, 8.0, 8.0], $fake->sleeps);
        self::assertSame([0.0, 0.0, 1.0, 2.0, 4.0, 8.0], array_map([RetryPolicy::class, 'backoff'], [0, 1, 2, 3, 4, 5]));
    }

    public function testRetriesRunOutAndTheLastAnswerIsRaised(): void
    {
        $fake = new Fake([Fake::token(), new Response(503), new Response(503), Fake::json(503, ['title' => 'Unavailable'])]);
        $this->expectException(ServerException::class);
        $this->expectExceptionMessage('(503) Unavailable');
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
    }

    public function testRetryAfterIsWaited(): void
    {
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '3']), Fake::json(200, Fake::subaccount())]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([3.0], $fake->sleeps);
    }

    public function testRetryAfterGetsUpToAQuarterMoreAtRandom(): void
    {
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '1']), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 0.0]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([1.0], $fake->sleeps);

        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '1']), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 0.999999]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertCount(1, $fake->sleeps);
        self::assertEqualsWithDelta(1.24999975, $fake->sleeps[0], 1e-9);
        self::assertLessThan(1.25, $fake->sleeps[0]);
    }

    public function testTheJitterStaysUnderAQuarterWhenTheRandomSourceGivesOne(): void
    {
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '1']), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 1.0]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertCount(1, $fake->sleeps);
        self::assertLessThan(1.25, $fake->sleeps[0]);
    }

    public function testAnHttpDateRetryAfterGetsTheJitterToo(): void
    {
        $when = gmdate('D, d M Y H:i:s', time() + 10) . ' GMT';
        $fake = new Fake([Fake::token(), new Response(503, ['Retry-After' => $when]), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 0.5]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertCount(1, $fake->sleeps);
        // 9 to 10 seconds left (the date has whole seconds), times 1.125; 8 as the lower bound, as
        // a second can pass between building the date and parsing it.
        self::assertGreaterThan(8 * 1.125, $fake->sleeps[0]);
        self::assertLessThanOrEqual(10 * 1.125, $fake->sleeps[0]);
    }

    public function testTheSixtySecondCapIsCheckedBeforeTheJitter(): void
    {
        // 60 is honoured even though 60 plus jitter is more than 60.
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '60']), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 0.5]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([67.5], $fake->sleeps);

        // 61 still ends the retries at once.
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '61'])], ['random' => static fn (): float => 0.0]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected RateLimitException');
        } catch (RateLimitException) {
        }
        self::assertSame([], $fake->sleeps);
    }

    public function testWithoutRetryAfterTheBackoffIsUnchanged(): void
    {
        $fake = new Fake([Fake::token(), new Response(503), new Response(503), Fake::json(200, Fake::subaccount())], ['random' => static fn (): float => 0.9]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([0.0, 1.0], $fake->sleeps);
    }

    public function testMalformedRetryAfterMeansTheUsualBackoff(): void
    {
        $fake = new Fake([Fake::token(), new Response(503, ['Retry-After' => '1.5']), new Response(503, ['Retry-After' => '1.5']), Fake::json(200, Fake::subaccount())]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame([0.0, 1.0], $fake->sleeps);
    }

    public function testRetryAfterLongerThanSixtySecondsEndsTheRetries(): void
    {
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => '61'])]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(61.0, $e->getRetryAfterSeconds());
        }
        self::assertCount(1, $fake->apiRequests());
        self::assertSame([], $fake->sleeps);
    }

    public function test413WithRetryAfterIsRetriedForGet(): void
    {
        $fake = new Fake([Fake::token(), new Response(413, ['Retry-After' => '1']), Fake::json(200, Fake::subaccount())]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertCount(2, $fake->apiRequests());
    }

    public function testPostAndPatchAreNeverResentAfterAnAnswer(): void
    {
        $fake = new Fake([Fake::token(), new Response(503)]);
        try {
            $fake->client->subaccounts->update(Fake::SUBACCOUNT, ['name' => 'Northwind']);
            self::fail('expected ServerException');
        } catch (ServerException) {
        }
        self::assertCount(1, $fake->apiRequests());
    }

    public function testConnectionFailuresAreRetriedForEveryMethod(): void
    {
        $request = new Request('PATCH', 'https://api.sandbox.astrada.co/x');
        $fake = new Fake([
            Fake::token(),
            new ConnectException('Could not resolve host', $request, null, ['errno' => 6]),
            Fake::json(200, ['subaccountId' => Fake::SUBACCOUNT]),
        ]);
        $fake->client->subaccounts->update(Fake::SUBACCOUNT, ['name' => 'Northwind']);
        self::assertCount(2, $fake->apiRequests());
    }

    public function testATimeoutOnAPatchIsNotRetried(): void
    {
        $request = new Request('PATCH', 'https://api.sandbox.astrada.co/x');
        $fake = new Fake([Fake::token(), new ConnectException('Operation timed out', $request, null, ['errno' => 28, 'request_size' => 300])]);
        try {
            $fake->client->subaccounts->update(Fake::SUBACCOUNT, ['name' => 'Northwind']);
            self::fail('expected AstradaTimeoutException');
        } catch (AstradaTimeoutException $e) {
            self::assertSame(0, $e->getStatus());
            self::assertNotNull($e->getCorrelationId());
            self::assertStringContainsString('Could not reach https://api.sandbox.astrada.co/subaccounts/', $e->getMessage());
        }
        self::assertCount(1, $fake->apiRequests());
    }

    public function testATimeoutOnAGetIsRetriedThenRaised(): void
    {
        $request = new Request('GET', 'https://api.sandbox.astrada.co/x');
        $timeout = static fn () => new ConnectException('Operation timed out', $request, null, ['errno' => 28, 'request_size' => 100]);
        $fake = new Fake([Fake::token(), $timeout(), $timeout(), $timeout()]);
        $this->expectException(AstradaTimeoutException::class);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        } finally {
            self::assertCount(3, $fake->apiRequests());
        }
    }

    public function testATlsFailureIsNotRetried(): void
    {
        $request = new Request('GET', 'https://api.sandbox.astrada.co/x');
        $fake = new Fake([Fake::token(), new ConnectException('SSL certificate problem', $request, null, ['errno' => 60])]);
        $this->expectException(AstradaConnectionException::class);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        } finally {
            self::assertCount(1, $fake->apiRequests());
        }
    }

    public function testTheTimeoutIsSentToTheHandler(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())], ['timeout' => 12.5]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(12.5, $fake->history[1]['options']['timeout']);
        self::assertSame(12.5, $fake->history[0]['options']['timeout']);
    }

    public function testSandboxDeletesAreNeverRetriedAndWaitLonger(): void
    {
        $fake = new Fake([Fake::token(), new Response(504)]);
        try {
            $fake->client->sandbox->deleteSubaccount(Fake::SUBACCOUNT);
            self::fail('expected ServerException');
        } catch (ServerException) {
        }
        self::assertCount(1, $fake->apiRequests());
        self::assertSame(300.0, $fake->history[1]['options']['timeout']);
        self::assertSame(60.0, $fake->history[1]['options']['connect_timeout']);
    }

    public function testASandboxDeleteThat401sOnlyForgetsTheToken(): void
    {
        $fake = new Fake([Fake::token('a'), Fake::json(401), Fake::token('b'), Fake::json(200, Fake::subaccount())]);
        try {
            $fake->client->sandbox->deleteSubaccount(Fake::SUBACCOUNT);
            self::fail('expected 401');
        } catch (\Astrada\Exceptions\UnauthorizedException) {
        }
        self::assertCount(1, $fake->apiRequests());
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame('Bearer b', $fake->apiRequests()[1]->getHeaderLine('Authorization'));
    }
}
