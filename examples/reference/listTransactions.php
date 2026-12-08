<?php

/*
 * listTransactions: GET /transactions
 * List transactions.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/listTransactions.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$page = $client->transactions->list(subaccountId: '11111111-1111-4111-8111-111111111111', limit: 10);

foreach ($page as $transaction) {
    echo $transaction->getDescriptor(), ' ', $transaction->getCardholderBillingSettledAmount(), "\n";
}
# endregion sample
