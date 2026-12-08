<?php

/*
 * getBankSubscription: GET /bank-subscriptions/{bankSubscriptionId}
 * Retrieve bank subscription (needs the banking:admin scope).
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getBankSubscription.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$subscription = $client->bankSubscriptions->get('eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee');

echo $subscription->getInstitutionName(), ' ', $subscription->getState(), "\n";
# endregion sample
