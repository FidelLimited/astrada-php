<?php

/*
 * Recipe 6: page through a subaccount's transactions and read each one's messages.
 *
 * A transaction is the summary (status, amounts, merchant). Its messages are what the card
 * network sent: the authorization, then the clearing, a reversal or a refund. This reads every
 * transaction of a subaccount, page by page (newest first: `order: 'desc'`, by `createdAt`), and
 * for each one fetches the messages its `_links.messages` lists with
 * $client->transactions->messages(), in the order Astrada recorded them (`createdDateTime`).
 *
 * A message's `dateTime` is the network's own value: Mastercard sends the merchant's local time
 * with no time zone, and clearings often carry 23:59:59 on their date. getDateTime() is a
 * \DateTime either way (a value with no offset is read in PHP's default time zone);
 * TransactionDateTime::of() gives the text the API sent and hasOffset() says which it is. Use the
 * transaction's getTransactionOccurrenceDate() for the day of the purchase.
 *
 * Scopes: transactions:read, transaction-messages:read.
 * Environment: sandbox or production.
 *
 * Run it:  php examples/06-transactions-and-messages.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), ASTRADA_SUBACCOUNT_ID, and optionally
 *          MAX_TRANSACTIONS (default 20).
 */

declare(strict_types=1);

namespace Astrada\Examples\TransactionsAndMessages;

use Astrada\Client;
use Astrada\Model\Transaction;
use Astrada\Model\TransactionMessage;
use Astrada\TransactionDateTime;

// cookbook:start message-ids
// The message ids are the last path segment of each `_links.messages` link.
// Transactions::messageIds($transaction) gives them in link order, so this code parses no URLs;
// $client->transactions->messages($transaction) uses it.

/** One transaction and its messages. */
final class TransactionWithMessages
{
    /** @param list<TransactionMessage> $messages */
    public function __construct(
        public readonly Transaction $transaction,
        public readonly array $messages,
    ) {
    }
}

// cookbook:end message-ids
// cookbook:start transactions-with-messages
/**
 * Yields each transaction of the subaccount with its messages. Pages are fetched as you read:
 * stop the loop and no more pages are read. `$maxTransactions` caps the total.
 *
 * @return \Generator<int, TransactionWithMessages>
 */
function transactionsWithMessages(Client $client, string $subaccountId, ?int $maxTransactions = null): \Generator
{
    if ($maxTransactions !== null && $maxTransactions <= 0) {
        return;
    }
    $count = 0;
    foreach ($client->transactions->listAll(subaccountId: $subaccountId, order: 'desc', limit: 50) as $transaction) {
        // One call per message, one at a time, which stays well clear of rate limits. The messages
        // come back oldest first; one without a createdDateTime goes last.
        yield new TransactionWithMessages($transaction, $client->transactions->messages($transaction));
        if ($maxTransactions !== null && ++$count >= $maxTransactions) {
            return; // stops reading pages
        }
    }
}
// cookbook:end transactions-with-messages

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
    $maximum = getenv('MAX_TRANSACTIONS') !== false ? (int) getenv('MAX_TRANSACTIONS') : 20;
    $client = clientFromEnv();
    // cookbook:start message-times
    foreach (transactionsWithMessages($client, requireEnv('ASTRADA_SUBACCOUNT_ID'), $maximum) as $item) {
        $t = $item->transaction;
        echo implode(' ', [$t->getTransactionOccurrenceDate()?->format('Y-m-d'), $t->getStatus(),
            $t->getTransactionHoldAmount(), $t->getTransactionCurrency(), $t->getDescriptor()]), "\n";
        foreach ($item->messages as $message) {
            $when = TransactionDateTime::of($message->getDateTime());
            // Mastercard sends the merchant's local time with no offset; Visa and Amex send UTC.
            $shown = match (true) {
                $when === null => '',
                !$when->isParsed() => $when->raw,
                !$when->hasOffset() => $when->raw . ' (local time)',
                default => $when->toDateTimeImmutable()?->format(DATE_ATOM) ?? $when->raw,
            };
            echo '   ', implode(' ', [$message->getMessageType(), $message->getResult(),
                $message->getTransactionAmount(), $shown]), "\n";
        }
    }
    // cookbook:end message-times
}

// Run directly (php examples/06-transactions-and-messages.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
