<?php

/*
 * updateBankLink: PATCH /bank-links/{bankLinkId}
 * Complete bank link.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/updateBankLink.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$bankLink = $client->bankLinks->update('lumen-freight-bank-link-0001', [
    'state' => 'completed',
]);

echo $bankLink->getState(), "\n";
# endregion sample
