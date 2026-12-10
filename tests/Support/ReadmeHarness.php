<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

use Astrada\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Runs the README's samples: every `new Astrada\Client(` in them is made here instead, with a
 * stand-in API that answers each route with a plausible body.
 */
final class ReadmeHarness
{
    public const SUBACCOUNT = '2f8a3c1e-5b6d-4e7f-8a9b-0c1d2e3f4a5b';
    public const CARD = '6c1f2a3b-4d5e-4f60-8a7b-9c0d1e2f3a4b';
    public const MISSING = '00000000-0000-4000-8000-000000000000';
    public const MESSAGE_HOLD = '7a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d';
    public const MESSAGE_CLEARING = '8b2c3d4e-5f6a-4b7c-9d8e-0f1a2b3c4d5e';

    /** @var list<RequestInterface> */
    public static array $requests = [];

    public static function client(mixed ...$arguments): Client
    {
        $arguments['handler'] ??= [self::class, 'answer'];
        $arguments['sleep'] = static function (float $seconds): void {
        };
        return new Client(...$arguments);
    }

    /** @param array<string, mixed> $options */
    public static function answer(RequestInterface $request, array $options): PromiseInterface
    {
        self::$requests[] = $request;
        $path = $request->getUri()->getPath();
        $method = $request->getMethod();
        $subaccount = [
            '_links' => ['self' => ['href' => '/subaccounts/' . self::SUBACCOUNT]],
            'id' => self::SUBACCOUNT, 'accountId' => self::SUBACCOUNT, 'name' => 'Northwind Travel',
            'createdAt' => '2026-12-01T10:00:00Z', 'updatedAt' => '2026-12-01T10:00:00Z',
        ];
        [$status, $body, $headers] = match (true) {
            str_ends_with($path, '/protocol/openid-connect/token') => [200, ['access_token' => 'readme-token',
                'token_type' => 'Bearer', 'expires_in' => 300, 'scope' => 'subaccounts:read card-subscriptions:read'], []],
            $path === '/subaccounts/' . self::MISSING => [404, ['title' => 'Not Found', 'detail' => 'No such subaccount'], []],
            $method === 'GET' && $path === '/subaccounts' => [200, ['_embedded' => ['subaccounts' => [$subaccount, $subaccount]],
                '_links' => ['next' => ['href' => '/subaccounts?cursor=next']]], []],
            $method === 'POST' && $path === '/subaccounts' => [201, $subaccount, []],
            $method === 'GET' && str_starts_with($path, '/subaccounts/') => [200, $subaccount, []],
            $path === '/enrollment-links' => [201, ['id' => self::CARD, 'url' => 'https://enroll.astrada.co/l/abc', 'kind' => 'cardholder'], []],
            $path === '/card-subscriptions' => [200, ['_embedded' => ['cardSubscriptions' => [
                ['id' => self::CARD, 'cardId' => self::CARD, 'subaccountId' => self::SUBACCOUNT, 'state' => 'active'],
            ]], '_links' => []], []],
            $path === '/card-verifications/3ds' => [200, ['_embedded' => ['cardVerifications' => [
                ['id' => self::CARD, 'cardId' => self::CARD, 'state' => 'failed', 'failureReason' => [
                    'category' => 'issuer_declined', 'description' => 'The bank declined the check.', 'retryable' => true]],
            ]], '_links' => []], []],
            $path === '/webhooks' && $method === 'POST' => [201, ['id' => self::CARD, 'secret' => 'whsec_x'], ['Idempotent-Replayed' => 'true']],
            $path === '/network-bulk-feeds' => [201, ['id' => self::CARD, 'network' => 'MASTERCARD'], []],
            // The sandbox refuses any other type with 400 (seen 2026-12-04: "`body.type` must be one of
            // `authorization | settlement`"), so a README sample with another value fails here too.
            $path === '/simulate/transactions'
                && !in_array(json_decode((string) $request->getBody(), true)['type'] ?? null, ['authorization', 'settlement'], true)
                => [400, ['title' => 'Bad Request', 'detail' => 'Request failed validation'], []],
            $path === '/simulate/transactions' => [202, ['transactionId' => self::CARD], []],
            str_starts_with($path, '/simulate/') => [202, null, []],
            $path === '/cards' => [200, ['_embedded' => ['cards' => [['id' => self::CARD]]], '_links' => []], []],
            $path === '/bank-links' => [200, ['items' => [['id' => 'bl_northwind', 'state' => 'active']],
                'pagination' => ['hasMore' => false]], []],
            $method === 'GET' && str_starts_with($path, '/transactions/') => [200, [
                '_links' => ['self' => ['href' => $path], 'messages' => [
                    ['href' => '/transaction-messages/' . self::MESSAGE_CLEARING], ['href' => '/transaction-messages/' . self::MESSAGE_HOLD]]],
                'id' => basename($path), 'cardId' => self::CARD, 'subaccountId' => self::SUBACCOUNT,
                '_embedded' => ['card' => ['id' => self::CARD, 'last4digits' => '4242']],
            ], []],
            $method === 'GET' && str_starts_with($path, '/transaction-messages/') => [200, [
                'id' => basename($path), 'cardId' => self::CARD, 'result' => 'APPROVED',
                'messageType' => basename($path) === self::MESSAGE_HOLD ? 'AUTH_REQU' : 'FINL_ADVC',
                'createdDateTime' => basename($path) === self::MESSAGE_HOLD ? '2026-12-01T10:00:00Z' : '2026-12-02T10:00:00Z',
            ], []],
            default => [200, new \stdClass(), []],
        };
        return Create::promiseFor(new Response($status, ['Content-Type' => 'application/json'] + $headers,
            $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR)));
    }
}
