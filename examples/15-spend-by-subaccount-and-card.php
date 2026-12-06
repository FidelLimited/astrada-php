<?php

/*
 * Recipe 15: spend over a date range, by subaccount and by card.
 *
 * Totals per currency, never added across currencies, with settled spend and pending spend
 * kept apart. Amounts are the card's billing amounts (`cardholderBilling*`, in
 * `cardholderBillingCurrency`): what the cardholder's statement shows, whatever currency the
 * merchant charged in.
 *
 * Which transactions count, and why (from the transaction schema and the use-cases guide):
 * - Settled spend is each transaction's `cardholderBillingSettledAmount`. Astrada keeps that amount
 *   up to date as clearings, reversals and refunds arrive, so adding it up nets them: a refund
 *   counts against spend, and a reversed hold counts nothing. A `SETTLED` transaction is final.
 * - Pending spend is the `cardholderBillingHoldAmount` of `PENDING` transactions only: money on
 *   hold, not yet charged, kept apart because it can still change or go away. A pending refund
 *   holds a negative amount, so it lowers pending spend.
 * - `DECLINED` transactions count nothing. `VOIDED` ones count nothing now (their hold is released),
 *   but VOIDED is not final: a clearing can still arrive and move the transaction to SETTLED,
 *   so run the report again later rather than treating a past one as closed.
 * - A status newer than this code counts its settled amount, like any other non-declined one.
 *
 * Filters: the transaction list filters by `subaccountId` and `cardId` (used here), and sorts by
 * `createdAt` (`order`), but has no date filter. So the date range is applied here, to
 * `transactionOccurrenceDate` (the network's date of the transaction; Mastercard sends its
 * settlement date, which can be a day after the purchase), and the reading stops once
 * transactions were created more than `$lookbackDays` before `$start`, newest first. A transaction
 * can be created before its occurrence date (an authorization that settles later), so keep a
 * margin; pass `lookbackDays: null` to read every transaction.
 *
 * Money: PHP has no built-in decimal type, and the SDK reads amounts as floats. So each amount is
 * turned into whole minor units (Money::toMinorUnits: cents for USD, none for JPY) and added as
 * integers; the totals are exact.
 *
 * Scopes: transactions:read.
 * Environment: sandbox or production.
 *
 * Run it:  php examples/15-spend-by-subaccount-and-card.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), ASTRADA_SUBACCOUNT_IDS (comma-separated),
 *          SPEND_FROM and SPEND_TO (YYYY-MM-DD, both days included).
 */

declare(strict_types=1);

namespace Astrada\Examples\SpendBySubaccountAndCard;

use Astrada\Client;
use Astrada\Model\Transaction;
use Astrada\Money;

// cookbook:start report-types
/** The spend of one group in one currency, in minor units (cents for USD): exact. */
final class SpendTotals
{
    public function __construct(
        public int $settledMinor = 0,
        // Pending spend (holds of PENDING transactions).
        public int $pendingMinor = 0,
        // The transactions counted.
        public int $transactions = 0,
    ) {
    }
}

final class SpendReport
{
    /** @var array<string, array<string, SpendTotals>> totals by subaccount id, then by currency */
    public array $bySubaccount = [];
    /** @var array<string, array<string, SpendTotals>> by card id; bank-sourced transactions with no card are under NO_CARD */
    public array $byCard = [];
}

const NO_CARD = 'no-card';

// cookbook:end report-types
// cookbook:start totals
/** @param array<string, SpendTotals> $group */
function add(array &$group, Transaction $transaction): void
{
    $currency = (string) $transaction->getCardholderBillingCurrency();
    $totals = $group[$currency] ??= new SpendTotals();
    // A missing amount counts as zero. A missing or malformed currency stops the report with
    // ApiValueException, as in the TypeScript recipe: amounts in an unknown currency cannot be added.
    $totals->settledMinor += Money::toMinorUnits($transaction->getCardholderBillingSettledAmount() ?? 0, $currency);
    if ($transaction->getStatus() === 'PENDING') {
        $totals->pendingMinor += Money::toMinorUnits($transaction->getCardholderBillingHoldAmount() ?? 0, $currency);
    }
    $totals->transactions += 1;
}

// cookbook:end totals
// cookbook:start spend-report
/**
 * Spend of each subaccount, and of each card in them, from `$start` to `$end` (YYYY-MM-DD, both
 * included). `$cardId` keeps one card's transactions (the list's `cardId` filter).
 *
 * @param list<string> $subaccountIds
 */
function spendReport(
    Client $client,
    array $subaccountIds,
    string $start,
    string $end,
    ?string $cardId = null,
    ?int $lookbackDays = 31,
): SpendReport {
    $stopBefore = $lookbackDays === null ? null
        : (new \DateTimeImmutable($start . 'T00:00:00Z'))->modify('-' . $lookbackDays . ' days');
    $report = new SpendReport();
    foreach ($subaccountIds as $subaccountId) {
        $report->bySubaccount[$subaccountId] ??= [];
        foreach ($client->transactions->listAll(subaccountId: $subaccountId, cardId: $cardId, order: 'desc', limit: 100) as $transaction) {
            $createdAt = $transaction->getCreatedAt();
            if ($stopBefore !== null && $createdAt !== null && $createdAt < $stopBefore) {
                break; // stops reading pages
            }
            $day = ($transaction->getTransactionOccurrenceDate() ?? $createdAt)?->format('Y-m-d');
            if ($day === null || $day < $start || $day > $end) {
                continue;
            }
            if ($transaction->getStatus() === 'DECLINED') {
                continue;
            }
            add($report->bySubaccount[$subaccountId], $transaction);
            $card = $transaction->getCardId() ?? NO_CARD;
            $report->byCard[$card] ??= [];
            add($report->byCard[$card], $transaction);
        }
    }
    return $report;
}
// cookbook:end spend-report

/** One total as text in major units, such as "USD 12.34". */
function formatTotal(string $currency, int $minor): string
{
    return $currency . ' ' . Money::toDecimalString($minor, $currency);
}

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function clientFromEnv(): Client
{
    $environment = getenv('ASTRADA_ENVIRONMENT') ?: 'sandbox';
    if (!in_array($environment, ['sandbox', 'production'], true)) {
        stop('ASTRADA_ENVIRONMENT must be sandbox or production');
    }
    // Reads ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and ASTRADA_CLIENT_SECRET.
    return new Client(environment: $environment);
}

function requireEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        stop('Set ' . $name);
    }
    return $value;
}

function main(): void
{
    $report = spendReport(clientFromEnv(), explode(',', requireEnv('ASTRADA_SUBACCOUNT_IDS')),
        requireEnv('SPEND_FROM'), requireEnv('SPEND_TO'));
    foreach (['subaccount' => $report->bySubaccount, 'card' => $report->byCard] as $title => $groups) {
        foreach ($groups as $groupId => $currencies) {
            foreach ($currencies as $currency => $totals) {
                printf("%s %s settled %s pending %s (%d transactions)\n", $title, $groupId,
                    formatTotal($currency, $totals->settledMinor), formatTotal($currency, $totals->pendingMinor), $totals->transactions);
            }
        }
    }
}

// Run directly (php examples/15-spend-by-subaccount-and-card.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
