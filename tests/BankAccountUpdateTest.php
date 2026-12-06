<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Tests\Support\Fake;
use PHPUnit\Framework\TestCase;

/** bankAccounts->update() with an array: each variant on its own is enough. */
final class BankAccountUpdateTest extends TestCase
{
    private const ACCOUNT = '7d3c1e9a-2b4f-4c6d-8e0f-1a2b3c4d5e6f';
    private const CARD = '0f1e2d3c-4b5a-4968-8776-655443322110';

    /** @return array<string, mixed> */
    private static function answer(string $state = 'active'): array
    {
        return ['id' => self::ACCOUNT, 'cardIds' => [self::CARD], 'state' => $state, 'updatedAt' => '2026-12-06T10:00:00Z'];
    }

    public function testCardIdsAloneAreSent(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, self::answer())]);
        $result = $fake->client->bankAccounts->update(self::ACCOUNT, ['cardIds' => [self::CARD]]);

        self::assertSame([self::CARD], $result->getCardIds());
        $sent = json_decode((string) $fake->apiRequests()[0]->getBody(), true);
        self::assertSame(['cardIds' => [self::CARD]], $sent);
        self::assertSame('PATCH', $fake->apiRequests()[0]->getMethod());
    }

    public function testADisconnectAloneIsSent(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, self::answer('disconnected'))]);
        $fake->client->bankAccounts->update(self::ACCOUNT, ['state' => 'disconnected', 'reason' => 'card closed']);

        $sent = json_decode((string) $fake->apiRequests()[0]->getBody(), true);
        self::assertSame(['state' => 'disconnected', 'reason' => 'card closed'], $sent);
    }
}
