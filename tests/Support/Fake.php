<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

use Astrada\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * A Client over Guzzle's MockHandler: queued answers, the requests it sent and the waits it made.
 */
final class Fake
{
    public const ACCOUNT = '11111111-2222-4333-8444-555555555555';
    public const SUBACCOUNT = '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10';

    public readonly MockHandler $mock;
    public readonly Client $client;
    /** @var list<array{request: RequestInterface}> */
    public array $history = [];
    /** @var list<float> */
    public array $sleeps = [];

    /**
     * @param list<mixed> $queue answers (Response objects, exceptions) in order
     * @param array<string, mixed> $options more Client constructor arguments
     */
    public function __construct(array $queue = [], array $options = [])
    {
        $this->mock = new MockHandler($queue);
        $handler = (Middleware::history($this->history))($this->mock);
        $this->client = new Client(...array_merge([
            'environment' => 'sandbox',
            'accountId' => self::ACCOUNT,
            'clientId' => 'client-id',
            'clientSecret' => 'client-secret',
            'handler' => $handler,
            'sleep' => function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
            // No Retry-After jitter unless a test passes its own 'random'.
            'random' => static fn (): float => 0.0,
        ], $options));
    }

    public static function token(string $value = 'token-1', int $expiresIn = 300, ?string $scope = null): Response
    {
        $body = ['access_token' => $value, 'token_type' => 'Bearer', 'expires_in' => $expiresIn];
        if ($scope !== null) {
            $body['scope'] = $scope;
        }
        return self::json(200, $body);
    }

    /** @param array<string, string> $headers */
    public static function json(int $status, mixed $body = null, array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'] + $headers,
            $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    public static function subaccount(string $id = self::SUBACCOUNT): array
    {
        return [
            '_links' => ['self' => ['href' => '/subaccounts/' . $id]],
            'accountId' => self::ACCOUNT,
            'id' => $id,
            'name' => 'Northwind Travel',
            'createdAt' => '2026-12-01T10:00:00Z',
            'updatedAt' => '2026-12-01T10:00:00Z',
            'configurations' => ['VISA' => ['countries' => ['USA', 'CAN']]],
        ];
    }

    /** The requests sent, in order. @return list<RequestInterface> */
    public function requests(): array
    {
        return array_map(static fn (array $entry): RequestInterface => $entry['request'], $this->history);
    }

    /** The API requests (not the sign-in). @return list<RequestInterface> */
    public function apiRequests(): array
    {
        return array_values(array_filter($this->requests(),
            static fn (RequestInterface $r): bool => !str_contains($r->getUri()->getPath(), '/protocol/openid-connect/token')));
    }

    public function tokenRequests(): int
    {
        return count($this->requests()) - count($this->apiRequests());
    }
}
