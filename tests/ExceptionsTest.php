<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExceptionsTest extends TestCase
{
    /** @return array<string, array{0: int, 1: array<string, mixed>, 2: class-string}> */
    public static function statuses(): array
    {
        return [
            '400' => [400, ['title' => 'Bad Request'], Exceptions\BadRequestException::class],
            '401' => [401, ['title' => 'Unauthorized'], Exceptions\UnauthorizedException::class],
            '403' => [403, ['title' => 'Forbidden'], Exceptions\ForbiddenException::class],
            '404' => [404, ['title' => 'Not Found'], Exceptions\NotFoundException::class],
            '409' => [409, ['title' => 'Conflict', 'code' => 'CARD_ENROLLMENT_OFF'], Exceptions\ConflictException::class],
            '409 in flight' => [409, ['code' => 'IDEMPOTENCY_KEY_IN_FLIGHT'], Exceptions\IdempotencyKeyInFlightException::class],
            '422' => [422, ['title' => 'Unprocessable'], Exceptions\UnprocessableEntityException::class],
            '422 reused' => [422, ['errorCode' => 'IDEMPOTENCY_KEY_REUSED'], Exceptions\IdempotencyKeyReusedException::class],
            '429' => [429, ['title' => 'Too Many Requests'], Exceptions\RateLimitException::class],
            '500' => [500, ['title' => 'Internal'], Exceptions\ServerException::class],
            '501' => [501, [], Exceptions\ServerException::class],
            '418' => [418, [], Exceptions\ApiException::class],
        ];
    }

    /**
     * @param array<string, mixed> $body
     * @param class-string $class
     */
    #[DataProvider('statuses')]
    public function testStatusMapsToItsError(int $status, array $body, string $class): void
    {
        // A 401 signs in again and resends once.
        $queue = $status === 401
            ? [Fake::token(), Fake::json($status, $body), Fake::token('t2'), Fake::json($status, $body)]
            : [Fake::token(), Fake::json($status, $body)];
        $fake = new Fake($queue, ['retries' => 0]);
        try {
            $fake->client->subaccounts->update(Fake::SUBACCOUNT, ['name' => 'x']);
            self::fail('expected ' . $class);
        } catch (Exceptions\AstradaException $e) {
            self::assertSame($class, $e::class);
            self::assertInstanceOf(Exceptions\ApiException::class, $e);
            self::assertSame($status, $e->getStatus());
            self::assertSame($status, $e->getCode());
        }
    }

    public function testProblemFieldsAndValidationItems(): void
    {
        $body = [
            'type' => 'about:blank', 'title' => 'Bad Request', 'detail' => 'The request is not valid', 'code' => 'VALIDATION',
            'errors' => [['instance' => '/name', 'title' => 'Too long', 'detail' => 'name is longer than 100']],
        ];
        $fake = new Fake([Fake::token(), Fake::json(400, $body, ['x-amzn-requestid' => 'req-123'])]);
        try {
            $fake->client->subaccounts->update(Fake::SUBACCOUNT, ['name' => 'x'], correlationId: 'corr-1');
            self::fail('expected BadRequestException');
        } catch (Exceptions\BadRequestException $e) {
            self::assertSame('Bad Request', $e->getTitle());
            self::assertSame('The request is not valid', $e->getDetail());
            self::assertSame('VALIDATION', $e->getErrorCode());
            self::assertSame([['instance' => '/name', 'title' => 'Too long', 'detail' => 'name is longer than 100']], $e->getItems());
            self::assertSame($body, $e->getRaw());
            self::assertSame(json_encode($body), $e->getBody());
            self::assertSame('req-123', $e->getRequestId());
            self::assertSame('corr-1', $e->getCorrelationId());
            self::assertSame(
                "(400) Bad Request: The request is not valid [VALIDATION]\n  - Too long; name is longer than 100\n"
                . 'Request id: req-123 (correlation id corr-1)',
                $e->getMessage(),
            );
        }
        self::assertSame('corr-1', $fake->apiRequests()[0]->getHeaderLine('x-correlation-id'));
    }

    public function testBankingApiNestJsBody(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(404, ['statusCode' => 404, 'message' => 'Bank link not found', 'error' => 'Not Found'])]);
        try {
            $fake->client->bankLinks->get('bl_123');
            self::fail('expected NotFoundException');
        } catch (Exceptions\NotFoundException $e) {
            self::assertSame('Not Found', $e->getTitle());
            self::assertSame('Bank link not found', $e->getDetail());
            self::assertNull($e->getErrorCode(), 'the NestJS "error" is the status name, not a code');
        }
    }

    public function testBodyThatIsNotJson(): void
    {
        $fake = new Fake([Fake::token(), new Response(502, [], '<html>Bad gateway</html>'), new Response(502, [], '<html>Bad gateway</html>'), new Response(502, [], '<html>Bad gateway</html>')]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected ServerException');
        } catch (Exceptions\ServerException $e) {
            self::assertSame('<html>Bad gateway</html>', $e->getRaw());
            self::assertNull($e->getTitle());
            self::assertStringStartsWith('(502) Bad Gateway', $e->getMessage());
        }
    }

    public function testRetryAfterAsAnHttpDate(): void
    {
        $when = gmdate('D, d M Y H:i:s \G\M\T', time() + 120);
        $fake = new Fake([Fake::token(), new Response(429, ['Retry-After' => $when])]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected RateLimitException');
        } catch (Exceptions\RateLimitException $e) {
            self::assertEqualsWithDelta(120.0, $e->getRetryAfterSeconds(), 3.0);
        }
    }

    public function testValuesAreCheckedBeforeSending(): void
    {
        $fake = new Fake();
        foreach ([
            fn () => $fake->client->subaccounts->get('not-a-uuid'),
            fn () => $fake->client->subaccounts->create(['configurations' => []]),
            fn () => $fake->client->binLookup->lookup(''),
            fn () => $fake->client->networkBulkFeeds->create(['network' => 'DISCOVER']),
            fn () => $fake->client->bankAccounts->update(Fake::SUBACCOUNT, ['nothing' => true]),
            fn () => $fake->client->cards->list(cursor: 'abc'),
        ] as $call) {
            try {
                $call();
                self::fail('expected ApiValueException');
            } catch (Exceptions\ApiValueException) {
            }
        }
        self::assertSame([], $fake->requests());
    }

    public function testASuccessBodyThatIsNotJsonIsAResponseValidationException(): void
    {
        $fake = new Fake([Fake::token(), new Response(200, [], '<html>not json</html>')]);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected ResponseValidationException');
        } catch (Exceptions\ResponseValidationException $e) {
            self::assertSame('<html>not json</html>', $e->getBody());
            self::assertInstanceOf(\Astrada\ApiException::class, $e->getPrevious());
        }
    }

    public function testUnknownFieldIsNamed(): void
    {
        $fake = new Fake();
        $this->expectException(Exceptions\ApiValueException::class);
        $this->expectExceptionMessage('params.configurations.visa is not a field of CreateSubaccountConfigurations (fields: VISA, MASTERCARD, AMEX)');
        $fake->client->subaccounts->create(['name' => 'Northwind', 'configurations' => ['visa' => ['countries' => '*']]]);
    }

    public function testMissingRequiredFieldIsNamed(): void
    {
        $fake = new Fake();
        $this->expectException(Exceptions\ApiValueException::class);
        $this->expectExceptionMessage('params.name is required');
        $fake->client->subaccounts->create(['configurations' => ['VISA' => ['countries' => '*']]]);
    }
}
