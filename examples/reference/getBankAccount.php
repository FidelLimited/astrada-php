<?php

/*
 * getBankAccount: GET /bank-accounts/{bankAccountId}
 * Retrieve bank account.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getBankAccount.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$account = $client->bankAccounts->get('bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb');

echo $account->getInstitutionName(), ' ', $account->getName(), ' ', $account->getMask(), "\n";
# endregion sample
