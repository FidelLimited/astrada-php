<?php

/*
 * refreshBankAccount: POST /bank-accounts/{bankAccountId}/refresh
 * Refresh bank account.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/refreshBankAccount.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$refresh = $client->bankAccounts->refresh('bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb');

echo 'Ask the account holder to sign in again: ', $refresh->getHostedLink(), "\n";
# endregion sample
