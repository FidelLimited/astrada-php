<?php

/*
 * getOpenNetworkBulkEnrollment: GET /network-bulk-enrollments/open
 * Check for an open network bulk enrollment.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getOpenNetworkBulkEnrollment.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$open = $client->networkBulkEnrollments->getOpen('11111111-1111-4111-8111-111111111111', 'MASTERCARD', '55555555');

echo $open->getOpen() ? 'open: ' . $open->getEnrollmentId() : 'none open', "\n";
# endregion sample
