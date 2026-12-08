<?php

/*
 * deleteBankLink: DELETE /bank-links/{bankLinkId}
 * Delete bank link (needs the banking:admin scope).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/deleteBankLink.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$client->bankLinks->delete('lumen-freight-bank-link-0001');

echo 'Deleted: ', $client->lastResponse()?->status, "\n";
# endregion sample
