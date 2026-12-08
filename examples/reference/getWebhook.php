<?php

/*
 * getWebhook: GET /webhooks/{webhookId}
 * Retrieve webhook.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getWebhook.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$webhook = $client->webhooks->get('66666666-6666-4666-8666-666666666666');

echo $webhook->getUrl(), "\n";
# endregion sample
