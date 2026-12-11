<?php

/*
 * deleteWebhook: DELETE /webhooks/{webhookId}
 * Delete webhook.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/deleteWebhook.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$client->webhooks->delete('aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa');

echo 'Deleted: ', $client->lastResponse()?->status, "\n";
# endregion sample
