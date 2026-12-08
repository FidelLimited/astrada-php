<?php

/*
 * createSubaccount: POST /subaccounts
 * Create subaccount.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/createSubaccount.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$subaccount = $client->subaccounts->create([
    'name' => 'Northwind Travel',
    'configurations' => [
        'VISA' => ['countries' => ['USA', 'CAN']],
        'MASTERCARD' => ['countries' => ['USA']],
    ],
]);

echo $subaccount->getId(), "\n";
# endregion sample
