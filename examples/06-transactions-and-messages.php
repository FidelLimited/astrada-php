<?php

/*
 * Recipe 6: page through a subaccount's transactions and read each one's messages.
 *
 * A transaction is the summary (status, amounts, merchant). Its messages are what the card
 * network sent: the authorization, then the clearing, a reversal or a refund. This reads every
 * transaction of a subaccount, page by page (newest first: `order: 'desc'`, by `createdAt`), and
 * for each one fetches the messages its `_links.messages` lists, in the order Astrada recorded
 * them (`createdDateTime`).
 *
 * A message's `dateTime` is the network's own value: Mastercard sends the merchant's local time
 * with no time zone, and clearings often carry 23:59:59 on their date. In PHP getDateTime() is a
 * \DateTime either way (a value with no offset is read in PHP's default time zone, so the clock
 * reading is kept but not the fact that it had no offset); the message's network says which it
 * is. Use the transaction's getTransactionOccurrenceDate() for the day of the purchase.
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
use Astrada\Model\Link;
use Astrada\Model\Transaction;
use Astrada\Model\TransactionMessage;

// cookbook:start message-ids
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

/** The message id at the end of a link. */
function messageIdOf(Link $link): string
{
    $href = (string) $link->getHref();
    $parts = array_filter(explode('/', explode('?', $href, 2)[0]), static fn (string $part): bool => $part !== '');
    $messageId = end($parts);
    if ($messageId === false) {
        throw new \InvalidArgumentException('No message id in link ' . var_export($href, true));
    }
    return $messageId;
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
        // One call per message, one at a time, which stays well clear of rate limits.
        $messages = [];
        foreach ($transaction->getLinks()?->getMessages() ?? [] as $link) {
            $messages[] = $client->transactionMessages->get(messageIdOf($link));
        }
        // A message without createdDateTime goes last rather than failing the sort.
        usort($messages, static fn (TransactionMessage $a, TransactionMessage $b): int =>
            [$a->getCreatedDateTime() === null, $a->getCreatedDateTime()] <=> [$b->getCreatedDateTime() === null, $b->getCreatedDateTime()]);
        yield new TransactionWithMessages($transaction, $messages);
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
            $when = $message->getDateTime();
            // Mastercard sends the merchant's local time with no offset; Visa and Amex send UTC.
            $shown = match (true) {
                $when === null => '',
                $message->getNetwork() === 'MASTERCARD' => $when->format('Y-m-d\TH:i:s') . ' (local time)',
                default => $when->format(DATE_ATOM),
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
