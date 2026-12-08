<?php

/*
 * createBankLink: POST /bank-links
 * Create bank link.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/createBankLink.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$bankLink = $client->bankLinks->create([
    'id' => 'lumen-freight-bank-link-0001',
    'subaccountId' => '11111111-1111-4111-8111-111111111111',
]);

echo 'Open this link to connect the bank: ', $bankLink->getHostedLink(), "\n";
# endregion sample
