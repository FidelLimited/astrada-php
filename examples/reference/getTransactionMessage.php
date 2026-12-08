<?php

/*
 * getTransactionMessage: GET /transaction-messages/{transactionMessageId}
 * Retrieve transaction message.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getTransactionMessage.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$message = $client->transactionMessages->get('55555555-5555-4555-8555-555555555555');

echo $message->getCardholderBillingAmount(), ' ', $message->getCardholderBillingCurrency(), "\n";
# endregion sample
