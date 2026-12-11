<?php

/*
 * backfillBankAccount: POST /bank-accounts/{bankAccountId}/backfill
 * Backfill bank account history (needs the banking:admin scope).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/backfillBankAccount.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$result = $client->bankAccounts->backfill('bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', [
    'startDate' => '2026-09-01',
    'endDate' => '2026-11-30',
]);

echo $result->getMatchesFound(), " matches\n";
# endregion sample
