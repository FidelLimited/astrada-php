<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\SpendBySubaccountAndCard\SpendTotals;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\SpendBySubaccountAndCard\money;
use function Astrada\Examples\SpendBySubaccountAndCard\plus;
use function Astrada\Examples\SpendBySubaccountAndCard\plusWhole;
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
            Cookbook::SUBACCOUNT => ['USD' => new SpendTotals('60.8', '19.5', 10), 'EUR' => new SpendTotals('7.77', '0', 1)],
            Cookbook::OTHER_SUBACCOUNT => ['JPY' => new SpendTotals('1200', '0', 1)],
        ], $report->bySubaccount);
        self::assertSame('60.8', $report->bySubaccount[Cookbook::SUBACCOUNT]['USD']->settled);
        self::assertEquals(['USD' => new SpendTotals('45', '0', 1), 'JPY' => new SpendTotals('1200', '0', 1)], $report->byCard[self::CARD_2]);
        self::assertEquals(['USD' => new SpendTotals('8', '0', 1)], $report->byCard[NO_CARD]);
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
        self::assertEquals(['USD' => new SpendTotals('0', '4', 1)], $report->bySubaccount[Cookbook::SUBACCOUNT]);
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
        self::assertEquals(new SpendTotals('1', '0', 1), $report->bySubaccount[Cookbook::SUBACCOUNT]['USD']);
        self::assertSame(['listTransactions'], $api->operations(), 'no page after the look-back is read');
        self::assertSame(self::CARD_1, $api->calls[0]->query('cardId'));

        $api = self::spendApi($pages);
        $everything = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30', lookbackDays: null);
        self::assertSame('5', $everything->bySubaccount[Cookbook::SUBACCOUNT]['USD']->settled);
        self::assertSame(['listTransactions', 'listTransactions'], $api->operations());
    }

    public function testTheMoneyArithmeticIsExact(): void
    {
        self::assertSame('0.1', money(0.1));
        self::assertSame('45.0', money(45.0));
        self::assertSame('45', money(45));
        self::assertSame('0.0', money(null));
        self::assertSame('0.3', plus(money(0.1), money(0.2))); // 0.1 + 0.2 as floats is 0.30000000000000004
        self::assertSame('0', plus('-5.5', '5.5'));
        self::assertSame('-0.25', plus('0', '-0.25'));
        self::assertSame('1200', plus('0', money(1200.0)));
        self::assertSame('100.01', plus('99.995', '0.015'));
    }

    public function testAmountsInExponentFormAreWrittenOutAndDoNotStopTheReport(): void
    {
        self::assertSame('1000000000000000.0', money(1.0E+15)); // written out already, like '45.0'
        self::assertSame('0.00001', money(1.0E-5));
        self::assertSame('-0.00000025', money(-2.5E-7));
        self::assertSame('12340000000000000.0', money(1.234E+16));
        self::assertSame('150000000000000000000', money(1.5E+20));
        $api = self::spendApi([Cookbook::SUBACCOUNT => [[
            self::spend(['cardholderBillingSettledAmount' => 1.0E-5]),
            self::spend(['cardholderBillingSettledAmount' => 2.5]),
        ]]]);
        $report = spendReport($api->client, [Cookbook::SUBACCOUNT], '2026-11-01', '2026-11-30');
        self::assertEquals(['USD' => new SpendTotals('2.50001', '0', 2)], $report->bySubaccount[Cookbook::SUBACCOUNT]);
    }

    public function testALongRoundingTailIsAddedExactlyOrRefusedNeverCut(): void
    {
        // 0.1 + 0.2 in floating point: its shortest text has 17 decimals.
        $tail = money(0.1 + 0.2);
        self::assertSame('0.30000000000000004', $tail);
        self::assertSame('0.30000000000000004', plusWhole('0', $tail));
        self::assertSame('0.000000000000000001', plusWhole('0', '0.000000000000000001'), 'leading zeros are not digits that overflow');
        // Lined up with 1234.5 it needs 21 digits: more than a PHP integer holds. Without bcmath it
        // throws; it never comes back as a clamped, wrong total.
        try {
            plusWhole('1234.5', $tail);
            self::fail('expected the 18-digit guard to throw');
        } catch (\OverflowException $e) {
            self::assertStringContainsString('more than 18 digits', $e->getMessage());
        }
        try {
            plusWhole('1234567890123456789', '1');
            self::fail('expected the 18-digit guard to throw');
        } catch (\OverflowException $e) {
            self::assertStringContainsString('bcmath', $e->getMessage());
        }
        self::assertSame('999999999999999999', plusWhole('999999999999999998', '1'));
        // plus() takes bcadd when the extension is loaded (the CI images have it), else the guard.
        if (extension_loaded('bcmath')) {
            self::assertSame('1234.80000000000000004', plus('1234.5', $tail));
            self::assertSame('0', plus('-5.5', '5.5'));
        } else {
            $this->expectException(\OverflowException::class);
            plus('1234.5', $tail);
        }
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
