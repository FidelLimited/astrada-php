<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Model\Link;
use Astrada\Model\Transaction;
use Astrada\Model\TransactionLinks;
use Astrada\Resources\Transactions;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\TransactionsAndMessages\transactionsWithMessages;

require_once Cookbook::EXAMPLES . '/06-transactions-and-messages.php';

/** examples/06-transactions-and-messages.php: the same cases as the other SDKs' recipe tests. */
final class Recipe06TransactionsAndMessagesTest extends TestCase
{
    private const M_AUTH = '00000000-0000-4000-8000-0000000000d1';
    private const M_CLEAR = '00000000-0000-4000-8000-0000000000d2';
    private const M_OTHER = '00000000-0000-4000-8000-0000000000d3';
    private const T1 = '00000000-0000-4000-8000-0000000000e1';
    private const T2 = '00000000-0000-4000-8000-0000000000e2';
    private const T3 = '00000000-0000-4000-8000-0000000000e3';
    private const RECORDED_AT = [
        self::M_AUTH => '2026-11-28T03:26:10.145Z',
        self::M_CLEAR => '2026-11-29T05:00:00.000Z',
        self::M_OTHER => '2026-11-27T01:00:00.000Z',
    ];

    public function testEveryPageAndEachTransactionsMessagesInRecordedOrder(): void
    {
        $api = self::transactionsApi();
        $seen = [];
        foreach (transactionsWithMessages($api->client, Cookbook::SUBACCOUNT) as $item) {
            $seen[] = [$item->transaction->getId(), array_map(
                static fn ($m): string => $m->getId() . ':' . $m->getMessageType(), $item->messages)];
        }
        self::assertSame([
            [self::T1, [self::M_AUTH . ':AUTH_REQU', self::M_CLEAR . ':FINL_ADVC']],
            [self::T2, []],
            [self::T3, [self::M_OTHER . ':AUTH_REQU']],
        ], $seen);
        // Pages are read as the loop reaches them.
        self::assertSame(['listTransactions', 'getTransactionMessage', 'getTransactionMessage',
            'listTransactions', 'getTransactionMessage'], $api->operations());
        self::assertSame(Cookbook::SUBACCOUNT, $api->calls[0]->query('subaccountId'));
        self::assertSame('50', $api->calls[0]->query('limit'));
        self::assertSame('desc', $api->calls[0]->query('order')); // newest first, as the header says
        $fetched = [];
        foreach ($api->calls as $call) {
            if ($call->operation === 'getTransactionMessage') {
                $fetched[] = basename($call->path);
            }
        }
        self::assertSame([self::M_CLEAR, self::M_AUTH, self::M_OTHER], $fetched);
        self::assertSame('c2', $api->calls[3]->query('cursor'));
    }

    public function testACapStopsReadingPagesAndMessageIdsComeFromLinks(): void
    {
        $api = self::transactionsApi();
        $ids = [];
        foreach (transactionsWithMessages($api->client, Cookbook::SUBACCOUNT, 1) as $item) {
            $ids[] = $item->transaction->getId();
        }
        self::assertSame([self::T1], $ids);
        self::assertSame(['listTransactions', 'getTransactionMessage', 'getTransactionMessage'], $api->operations());

        // The ids the recipe reads come from the links, as Transactions::messageIds() reads them.
        $links = [new Link(['href' => '/transaction-messages/abc']), new Link(['href' => 'https://api.example/transaction-messages/def?x=1']),
            new Link(['href' => ''])];
        $transaction = new Transaction(['links' => new TransactionLinks(['messages' => $links])]);
        self::assertSame(['abc', 'def'], Transactions::messageIds($transaction));
    }

    /**
     * A link sent as a bare path ("/transaction-messages/x", as the API has sent a message's self
     * link) is read as its href, as in the other SDKs' recipe tests, so its message is fetched.
     */
    public function testALinkSentAsABarePathIsReadAsItsHref(): void
    {
        $api = new MockApi();
        $api->respond('listTransactions', 200, Cookbook::page('transactions', [
            array_replace(self::transaction(self::T1, []), ['_links' => ['messages' => ['/transaction-messages/' . self::M_AUTH]]]),
        ]));
        $api->respond('getTransactionMessage', 200, array_replace(
            Cookbook::recorded('GET_transaction-messages_id.200.json'), ['id' => self::M_AUTH]));
        $ids = [];
        foreach (transactionsWithMessages($api->client, Cookbook::SUBACCOUNT) as $item) {
            foreach ($item->messages as $message) {
                $ids[] = $message->getId();
            }
        }
        self::assertSame([self::M_AUTH], $ids);
        self::assertSame(['listTransactions', 'getTransactionMessage'], $api->operations());
        self::assertSame(self::M_AUTH, basename($api->calls[1]->path));
    }

    private static function transactionsApi(): MockApi
    {
        $api = new MockApi();
        $api->respond('listTransactions', handler: static fn (MockCall $call): array => $call->query('cursor') === 'c2'
            ? [200, Cookbook::page('transactions', [self::transaction(self::T3, [self::M_OTHER])])]
            : [200, Cookbook::page('transactions', [self::transaction(self::T1, [self::M_CLEAR, self::M_AUTH]), self::transaction(self::T2, [])],
                '/transactions?subaccountId=' . Cookbook::SUBACCOUNT . '&limit=50&cursor=c2')]);
        $api->respond('getTransactionMessage', handler: static function (MockCall $call): array {
            $messageId = basename($call->path);
            return [200, array_replace(Cookbook::recorded('GET_transaction-messages_id.200.json'), [
                'id' => $messageId,
                'createdDateTime' => self::RECORDED_AT[$messageId],
                'messageType' => $messageId === self::M_CLEAR ? 'FINL_ADVC' : 'AUTH_REQU',
            ])];
        });
        return $api;
    }

    /**
     * @param list<string> $messageIds
     * @return array<string, mixed>
     */
    private static function transaction(string $id, array $messageIds): array
    {
        $body = Cookbook::transaction(['id' => $id, 'subaccountId' => Cookbook::SUBACCOUNT]);
        $body['_links']['messages'] = array_map(static fn (string $m): array => ['href' => '/transaction-messages/' . $m], $messageIds);
        return $body;
    }
}
