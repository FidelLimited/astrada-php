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
 * turned into exact decimal text, from its shortest form (0.1 stays "0.1", never in exponent
 * form), and the texts are added with bcadd when the bcmath extension is loaded, else as whole
 * numbers with the decimals lined up (up to 18 digits; a longer total throws rather than come out
 * wrong). The totals are exact.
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

// cookbook:start report-types
/** The spend of one group in one currency. Amounts are exact decimal text, such as "60.8". */
final class SpendTotals
{
    public function __construct(
        public string $settled = '0',
        // Pending spend: holds of PENDING transactions.
        public string $pending = '0',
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

/**
 * An API amount as exact decimal text, from its shortest form (0.1 stays "0.1"), never in exponent
 * form (1.0E-5 becomes "0.00001"). A missing amount counts as zero, so one incomplete transaction
 * cannot stop the report.
 */
function money(float|int|null $amount): string
{
    $text = is_int($amount) ? (string) $amount : var_export($amount ?? 0.0, true);
    if (preg_match('/^(-?)(\d+)(?:\.(\d+))?E([+-]\d+)$/i', $text, $m) === 1) {
        // Move the decimal point of the shortest form by the exponent, digit by digit.
        $digits = $m[2] . $m[3];
        $point = strlen($m[2]) + (int) $m[4];
        $text = $m[1] . match (true) {
            $point <= 0 => '0.' . str_repeat('0', -$point) . $digits,
            $point >= strlen($digits) => $digits . str_repeat('0', $point - strlen($digits)),
            default => substr($digits, 0, $point) . '.' . substr($digits, $point),
        };
        $text = str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
        $text = preg_replace('/^(-?)0+(?=\d)/', '$1', $text) ?? $text;
    }
    if (preg_match('/^-?\d+(\.\d+)?$/', $text) !== 1) {
        throw new \UnexpectedValueException('Not an amount: ' . $text);
    }
    return $text;
}

/** $a + $b, exact: with bcadd when the bcmath extension is loaded, else as whole numbers. */
function plus(string $a, string $b): string
{
    if (!extension_loaded('bcmath')) {
        return plusWhole($a, $b);
    }
    $decimals = static fn (string $x): int => ($dot = strpos($x, '.')) === false ? 0 : strlen($x) - $dot - 1;
    /**
     * @var numeric-string $a
     * @var numeric-string $b
     */
    $sum = bcadd($a, $b, max($decimals($a), $decimals($b)));
    $sum = str_contains($sum, '.') ? rtrim(rtrim($sum, '0'), '.') : $sum;
    return $sum === '-0' ? '0' : $sum;
}

/**
 * $a + $b, exact, without bcmath: both are lined up to the same number of decimals and added as
 * whole numbers. A PHP integer holds 18 digits safely, so a longer one throws instead of being cut.
 */
function plusWhole(string $a, string $b): string
{
    $decimals = static fn (string $x): int => ($dot = strpos($x, '.')) === false ? 0 : strlen($x) - $dot - 1;
    $places = max($decimals($a), $decimals($b));
    $whole = static function (string $x) use ($places, $decimals): int {
        $aligned = str_replace('.', '', $x . str_repeat('0', $places - $decimals($x)));
        if (strlen(ltrim($aligned, '-0')) > 18) {
            throw new \OverflowException(sprintf('The total %s has more than 18 digits at %d decimals; install the bcmath '
                . 'extension to add it exactly', $x, $places));
        }
        return (int) $aligned;
    };
    $sum = $whole($a) + $whole($b);
    $digits = str_pad((string) abs($sum), $places + 1, '0', STR_PAD_LEFT);
    $fraction = rtrim(substr($digits, strlen($digits) - $places), '0');
    return ($sum < 0 ? '-' : '') . substr($digits, 0, strlen($digits) - $places) . ($fraction === '' ? '' : '.' . $fraction);
}

// cookbook:end report-types
// cookbook:start totals
/** @param array<string, SpendTotals> $group */
function add(array &$group, Transaction $transaction): void
{
    $totals = $group[(string) $transaction->getCardholderBillingCurrency()] ??= new SpendTotals();
    $totals->settled = plus($totals->settled, money($transaction->getCardholderBillingSettledAmount()));
    if ($transaction->getStatus() === 'PENDING') {
        $totals->pending = plus($totals->pending, money($transaction->getCardholderBillingHoldAmount()));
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
                printf("%s %s settled %s %s pending %s %s (%d transactions)\n", $title, $groupId, $currency,
                    $totals->settled, $currency, $totals->pending, $totals->transactions);
            }
        }
    }
}

// Run directly (php examples/15-spend-by-subaccount-and-card.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
