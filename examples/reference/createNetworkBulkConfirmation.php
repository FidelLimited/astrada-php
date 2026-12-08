<?php

/*
 * createNetworkBulkConfirmation: POST /network-bulk-confirmations
 * Create network bulk confirmation.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/createNetworkBulkConfirmation.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$confirmation = $client->networkBulkEnrollments->createConfirmation([
    'requestId' => 'ffffffff-ffff-4fff-8fff-ffffffffffff',
    'subaccountId' => '11111111-1111-4111-8111-111111111111',
    'network' => 'MASTERCARD',
    'bin' => '55555555',
    'grade' => 'high',
    'company' => ['legalName' => 'Lumen Freight, Inc.'],
    'cardAdmin' => ['name' => 'Jordan Reyes', 'email' => 'jordan.reyes@lumenfreight.example'],
]);

echo $confirmation->getId(), ' ', $confirmation->getState(), "\n";
# endregion sample
