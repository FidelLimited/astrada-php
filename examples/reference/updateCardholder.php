<?php

/*
 * updateCardholder: PATCH /cards/{cardId}/cardholder
 * Update cardholder information.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/updateCardholder.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$cardholder = $client->cards->updateCardholder('22222222-2222-4222-8222-222222222222', [
    'subaccountId' => '11111111-1111-4111-8111-111111111111',
    'firstName' => 'Jordan',
    'lastName' => 'Reyes',
    'email' => 'jordan.reyes@lumenfreight.example',
]);

echo $cardholder->getEmail(), "\n";
# endregion sample
