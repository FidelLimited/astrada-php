<?php

/*
 * simulateTransaction: POST /simulate/transactions
 * Simulate a transaction (sandbox only).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/simulateTransaction.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$accepted = $client->sandbox->simulateTransaction([
    'cardId' => '22222222-2222-4222-8222-222222222222',
    'type' => 'authorization',
    'amount' => 4500, // minor units: 45.00
    'currency' => 'USD',
    'merchant' => ['name' => 'LUMEN FREIGHT FUEL', 'mcc' => '5542'],
]);

echo $accepted->getMessageId(), "\n";
# endregion sample
