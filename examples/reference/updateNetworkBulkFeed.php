<?php

/*
 * updateNetworkBulkFeed: PATCH /network-bulk-feeds/{networkBulkFeedId}
 * Update a network bulk feed.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/updateNetworkBulkFeed.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$feed = $client->networkBulkFeeds->update('88888888-8888-4888-8888-888888888888', [
    'expectedCardCount' => 5000,
]);

echo $feed->getExpectedCardCount(), "\n";
# endregion sample
