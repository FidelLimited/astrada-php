<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\SpendBySubaccountAndCard\SpendTotals;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\SpendBySubaccountAndCard\formatTotal;
use function Astrada\Examples\SpendBySubaccountAndCard\spendReport;

use const Astrada\Examples\SpendBySubaccountAndCard\NO_CARD;

require_once Cookbook::EXAMPLES . '/15-spend-by-subaccount-and-card.php';

/** examples/15-spend-by-subaccount-and-card.php: the same cases as the other SDKs' recipe tests. */
final class Recipe15SpendBySubaccountAndCardTest extends TestCase
{
    private const CARD_1 = '00000000-0000-4000-8000-000000000c01';
    private const CARD_2 = '00000000-0000-4000-8000-000000000c02';
    private static int $sequence = 0;

    public function testTotalsPerCurrencyRefundsNettedPendingApart(): void
    {
        $pages = [
            Cookbook::SUBACCOUNT => [
                [self::spend(['cardholderBillingSettledAmount' => 0.1]),
                    self::spend(['cardholderBillingSettledAmount' => 0.2]),
                    self::spend(['cardholderBillingSettledAmount' => 45, 'cardId' => self::CARD_2]),
                    self::spend(['cardholderBillingSettledAmount' => -5.5, 'transactionType' => 'CREDIT_01']), // a refund
                    self::spend(['status' => 'PENDING', 'cardholderBillingHoldAmount' => 20]),
                    self::spend(['status' => 'PENDING', 'cardholderBillingSettledAmount' => 10, 'cardholderBillingHoldAmount' => 2.5])], // part settled
                [self::spend(['status' => 'PENDING', 'cardholderBillingHoldAmount' => -3, 'transactionType' => 'CREDIT_01']), // a pending refund
                    self::spend(['status' => 'DECLINED', 'cardholderBillingHoldAmount' => 99, 'cardholderBillingSettledAmount' => 99]),
                    self::spend(['status' => 'VOIDED']),
                    self::spend(['cardholderBillingCurrency' => 'EUR', 'cardholderBillingSettledAmount' => 7.77]),
                    self::spend(['cardholderBillingSettledAmount' => 1000, 'transactionOccurrenceDate' => '2026-12-01']), // after the range
                    self::spend(['cardholderBillingSettledAmount' => 3, 'transactionOccurrenceDate' => null, 'createdAt' => '2026-11-03T08:00:00.000Z']),
                    self::spend(['cardholderBillingSettledAmount' => 8, 'cardId' => null, 'network' => 'OPEN_BANKING'])], // bank-sourced, no card
            ],
            Cookbook::OTHER_SUBACCOUNT => [[self::spend(['subaccountId' => Cookbook::OTHER_SUBACCOUNT, 'cardholderBillingCurrency' => 'JPY',
                'cardholderBillingSettledAmount' => 1200, 'cardId' => self::CARD_2])]],
        ];
        $api = self::spendApi($pages);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT, Cookbook::OTHER_SUBACCOUNT], '2026-11-01', '2026-11-30');
        self::assertEquals([
            Cookbook::SUBACCOUNT => ['USD' => new SpendTotals(6080, 1950, 10), 'EUR' => new SpendTotals(777, 0, 1)],
            Cookbook::OTHER_SUBACCOUNT => ['JPY' => new SpendTotals(1200, 0, 1)],
        ], $report->bySubaccount);
        self::assertSame(6080, $report->bySubaccount[Cookbook::SUBACCOUNT]['USD']->settledMinor);
        self::assertSame('USD 60.8', formatTotal('USD', $report->bySubaccount[Cookbook::SUBACCOUNT]['USD']->settledMinor));
        self::assertSame('JPY 1200', formatTotal('JPY', 1200));
        self::assertEquals(['USD' => new SpendTotals(4500, 0, 1), 'JPY' => new SpendTotals(1200, 0, 1)], $report->byCard[self::CARD_2]);
        self::assertEquals(['USD' => new SpendTotals(800, 0, 1)], $report->byCard[NO_CARD]);
        self::assertSame(['listTransactions', 'listTransactions', 'listTransactions'], $api->operations());
        self::assertSame(Cookbook::SUBACCOUNT, $api->calls[0]->query('subaccountId'));
        self::assertSame('desc', $api->calls[0]->query('order'));
        self::assertSame('100', $api->calls[0]->query('limit'));
        self::assertNull($api->calls[0]->query('cardId'));
        self::assertSame(Cookbook::OTHER_SUBACCOUNT, $api->calls[2]->query('subaccountId'));
    }

    public function testAPendingTransactionWithNoSettledAmountYetCountsAsZeroSettled(): void
    {
        $api = self::spendApi([Cookbook::SUBACCOUNT => [[
            self::spend(['status' => 'PENDING', 'cardholderBillingSettledAmount' => null, 'cardholderBillingHoldAmount' => 4]),
        ]]]);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30');
        self::assertEquals(['USD' => new SpendTotals(0, 400, 1)], $report->bySubaccount[Cookbook::SUBACCOUNT]);
    }

    public function testStopsAtTheLookbackAndSendsTheCardFilter(): void
    {
        $pages = [Cookbook::SUBACCOUNT => [
            [self::spend(['cardholderBillingSettledAmount' => 1, 'createdAt' => '2026-11-05T00:00:00.000Z']),
                self::spend(['cardholderBillingSettledAmount' => 2, 'createdAt' => '2026-09-15T00:00:00.000Z', 'transactionOccurrenceDate' => '2026-09-15'])],
            [self::spend(['cardholderBillingSettledAmount' => 4])],
        ]];
        $api = self::spendApi($pages);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30', cardId: self::CARD_1);
        self::assertEquals(new SpendTotals(100, 0, 1), $report->bySubaccount[Cookbook::SUBACCOUNT]['USD']);
        self::assertSame(['listTransactions'], $api->operations(), 'no page after the look-back is read');
        self::assertSame(self::CARD_1, $api->calls[0]->query('cardId'));

        $api = self::spendApi($pages);
        $everything = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30', lookbackDays: null);
        self::assertSame(500, $everything->bySubaccount[Cookbook::SUBACCOUNT]['USD']->settledMinor);
        self::assertSame(['listTransactions', 'listTransactions'], $api->operations());
    }

    public function testTotalsAreWholeMinorUnitsSoTheSumsAreExact(): void
    {
        // 0.1 + 0.2 as floats is 0.30000000000000004; as cents it is 30.
        $api = self::spendApi([Cookbook::SUBACCOUNT => [[
            self::spend(['cardholderBillingSettledAmount' => 0.1]),
            self::spend(['cardholderBillingSettledAmount' => 0.2]),
            self::spend(['cardholderBillingSettledAmount' => -5.5]),
            self::spend(['cardholderBillingSettledAmount' => 5.5]),
            self::spend(['cardholderBillingCurrency' => 'KWD', 'cardholderBillingSettledAmount' => 1.005]),
        ]]]);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30');
        self::assertEquals(['USD' => new SpendTotals(30, 0, 4), 'KWD' => new SpendTotals(1005, 0, 1)],
            $report->bySubaccount[Cookbook::SUBACCOUNT]);
        self::assertSame('USD 0.3', formatTotal('USD', 30));
        self::assertSame('USD -0.25', formatTotal('USD', -25));
        self::assertSame('KWD 1.005', formatTotal('KWD', 1005));
    }

    public function testAmountsInExponentFormDoNotStopTheReport(): void
    {
        $api = self::spendApi([Cookbook::SUBACCOUNT => [[
            self::spend(['cardholderBillingSettledAmount' => 1.0E-5]), // less than half a cent: 0
            self::spend(['cardholderBillingSettledAmount' => 2.5]),
            self::spend(['cardholderBillingSettledAmount' => 1.0E+15]),
        ]]]);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30');
        self::assertEquals(['USD' => new SpendTotals(100_000_000_000_000_250, 0, 3)], $report->bySubaccount[Cookbook::SUBACCOUNT]);
    }

    /**
     * The recorded transaction, as a list sends it, with these fields.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function spend(array $fields): array
    {
        self::$sequence++;
        return array_replace(Cookbook::transaction([
            'id' => sprintf('00000000-0000-4000-8000-0000000002%02d', self::$sequence % 100), 'subaccountId' => Cookbook::SUBACCOUNT,
            'cardId' => self::CARD_1, 'status' => 'SETTLED', 'cardholderBillingCurrency' => 'USD',
            'cardholderBillingSettledAmount' => 0, 'cardholderBillingHoldAmount' => 0,
            'transactionOccurrenceDate' => '2026-11-10', 'createdAt' => '2026-11-10T12:00:00.000Z',
        ]), $fields);
    }

    /** @param array<string, list<list<array<string, mixed>>>> $pagesBySubaccount */
    private static function spendApi(array $pagesBySubaccount): MockApi
    {
        $api = new MockApi();
        $api->respond('listTransactions', handler: static function (MockCall $call) use ($pagesBySubaccount): array {
            $pages = $pagesBySubaccount[$call->query('subaccountId') ?? ''];
            $index = (int) ($call->query('cursor') ?? 0);
            return [200, Cookbook::page('transactions', $pages[$index],
                $index + 1 < count($pages) ? '/transactions?cursor=' . ($index + 1) : null)];
        });
        return $api;
    }
}
