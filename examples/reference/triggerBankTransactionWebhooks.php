<?php

/*
 * triggerBankTransactionWebhooks: POST /bank-transactions/{subaccountId}/webhooks
 * Trigger bank transaction webhooks (needs the banking:admin scope).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/triggerBankTransactionWebhooks.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$result = $client->bankTransactions->triggerWebhooks('11111111-1111-4111-8111-111111111111', [
    'ids' => ['dddddddd-dddd-4ddd-8ddd-dddddddddddd'],
    'webhooks' => ['banktransaction.created'],
]);

echo $result->getEmitted(), ' webhooks sent', "\n";
# endregion sample
