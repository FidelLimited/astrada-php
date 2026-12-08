<?php

/*
 * createWebhook: POST /webhooks
 * Create webhook.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/createWebhook.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$webhook = $client->webhooks->create([
    'url' => 'https://lumenfreight.example/astrada/webhooks',
    'description' => 'Card transactions for Lumen Freight',
    'eventTypes' => ['transaction.created', 'transaction.updated'],
    'subaccountId' => '11111111-1111-4111-8111-111111111111',
]);

// Store $webhook->getSecret() now: it checks the signature of every delivery.
echo $webhook->getId(), "\n";
# endregion sample
