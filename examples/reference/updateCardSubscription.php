<?php

/*
 * updateCardSubscription: PATCH /card-subscriptions/{subscriptionId}
 * Update card subscription.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/updateCardSubscription.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$subscription = $client->cardSubscriptions->update('33333333-3333-4333-8333-333333333333', [
    'state' => 'deactivated',
    'deactivationReason' => 'cardholder_offboarded',
]);

echo $subscription->getState(), "\n";
# endregion sample
