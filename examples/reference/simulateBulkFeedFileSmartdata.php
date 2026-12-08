<?php

/*
 * simulateBulkFeedFileSmartdata: POST /simulate/ingestion/smartdata
 * Simulate a Mastercard bulk file (sandbox only).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/simulateBulkFeedFileSmartdata.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$client->sandbox->simulateBulkFeedFileSmartdata([
    'networkReference' => 'G1234567',
    'cardCount' => 5,
]);

echo 'Accepted: ', $client->lastResponse()?->status, "\n";
# endregion sample
