<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\ListCardsWithState\CardRow;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\ListCardsWithState\cardsWithState;

require_once Cookbook::EXAMPLES . '/05-list-cards-with-state.php';

/** examples/05-list-cards-with-state.php: the same cases as the other SDKs' recipe tests. */
final class Recipe05ListCardsWithStateTest extends TestCase
{
    private const CARD_A = '00000000-0000-4000-8000-00000000aaaa';
    private const CARD_B = '00000000-0000-4000-8000-00000000bbbb';
    private const CARD_C = '00000000-0000-4000-8000-00000000cccc';

    public function testOneRowPerCard(): void
    {
        $s = static fn (int $n): string => '00000000-0000-4000-8000-0000000000c' . $n;
        // Card A: re-enrolled; the active subscription is older than the deactivated one.
        // Card B: no active one; the newest wins. Card C: pending, and its card was not embedded.
        $page1 = [self::subscription($s(1), self::CARD_A, 'deactivated', '2026-11-20T00:00:00.000Z'),
            self::subscription($s(2), self::CARD_B, 'expired', '2026-01-01T00:00:00.000Z')];
        $page2 = [self::subscription($s(3), self::CARD_A, 'active', '2026-10-01T00:00:00.000Z'),
            self::subscription($s(4), self::CARD_B, 'deactivated', '2026-06-01T00:00:00.000Z'),
            self::subscription($s(5), self::CARD_C, 'pending', '2026-11-01T00:00:00.000Z', false)];
        $api = new MockApi();
        $api->respond('listCardSubscriptions', handler: static fn (MockCall $call): array => $call->query('offset') === '2'
            ? [200, Cookbook::page('cardSubscriptions', $page2)]
            : [200, Cookbook::page('cardSubscriptions', $page1,
                '/card-subscriptions?subaccountId=' . Cookbook::SUBACCOUNT . '&expand=card&limit=100&offset=2')]);

        $rows = cardsWithState($api->client, Cookbook::SUBACCOUNT);

        self::assertSame(['listCardSubscriptions', 'listCardSubscriptions'], $api->operations());
        self::assertSame(Cookbook::SUBACCOUNT, $api->calls[0]->query('subaccountId'));
        self::assertSame('card', $api->calls[0]->query('expand'));
        self::assertSame('100', $api->calls[0]->query('limit'));
        self::assertSame('2', $api->calls[1]->query('offset'));
        $byCard = [];
        foreach ($rows as $row) {
            $byCard[$row->cardId] = $row;
        }
        self::assertCount(3, $rows);
        self::assertEquals(new CardRow(self::CARD_A, 'aaaa', 'mastercard', '03/2029', 'active', $s(3), '2026-10-01T00:00:00+00:00'),
            $byCard[self::CARD_A]);
        self::assertSame([$s(4), 'deactivated'], [$byCard[self::CARD_B]->subscriptionId, $byCard[self::CARD_B]->state]);
        self::assertSame('pending', $byCard[self::CARD_C]->state);
        self::assertNull($byCard[self::CARD_C]->last4);
    }

    public function testACardWithNoExpiryShowsNoExpiry(): void
    {
        $subscription = self::subscription('00000000-0000-4000-8000-0000000000c9', self::CARD_A, 'active', '2026-10-01T00:00:00.000Z');
        $subscription['_embedded']['card']['expiryMonth'] = null;
        $subscription['_embedded']['card']['expiryYear'] = null;
        $api = new MockApi();
        $api->respond('listCardSubscriptions', 200, Cookbook::page('cardSubscriptions', [$subscription]));
        $rows = cardsWithState($api->client, Cookbook::SUBACCOUNT);
        self::assertSame('aaaa', $rows[0]->last4);
        self::assertNull($rows[0]->expiry);
    }

    /** @return array<string, mixed> */
    private static function subscription(string $id, string $cardId, string $state, string $createdAt, bool $withCard = true): array
    {
        $body = array_replace(Cookbook::recorded('GET_card-subscriptions.200.json')['_embedded']['cardSubscriptions'][0],
            ['id' => $id, 'cardId' => $cardId, 'state' => $state, 'createdAt' => $createdAt, 'subaccountId' => Cookbook::SUBACCOUNT]);
        unset($body['_embedded']);
        if ($withCard) {
            $body['_embedded'] = ['card' => array_replace(Cookbook::recorded('GET_cards_id.200.json'),
                ['id' => $cardId, 'last4digits' => substr($cardId, -4), 'expiryMonth' => 3, 'expiryYear' => 2029])];
        }
        return $body;
    }
}
