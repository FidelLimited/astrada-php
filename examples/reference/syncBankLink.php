<?php

/*
 * syncBankLink: POST /bank-links/{bankLinkId}/sync
 * Sync bank link (needs the banking:admin scope).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/syncBankLink.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$result = $client->bankLinks->sync('lumen-freight-bank-link-0001', [
    'webhooks' => ['banktransaction.created'],
]);

echo $result->getMessage(), "\n";
# endregion sample
