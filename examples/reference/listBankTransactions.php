<?php

/*
 * listBankTransactions: GET /bank-transactions/{subaccountId}
 * List bank transactions.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/listBankTransactions.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$page = $client->bankTransactions->list('11111111-1111-4111-8111-111111111111', bankAccountId: 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', limit: 10);

foreach ($page as $transaction) {
    echo $transaction->getDate()?->format('Y-m-d'), ' ', $transaction->getMerchantName(), ' ', $transaction->getAmount(), "\n";
}
# endregion sample
