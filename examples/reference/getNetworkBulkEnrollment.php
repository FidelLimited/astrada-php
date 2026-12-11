<?php

/*
 * getNetworkBulkEnrollment: GET /network-bulk-enrollments/{networkBulkEnrollmentId}
 * Retrieve a network bulk enrollment.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getNetworkBulkEnrollment.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$enrollment = $client->networkBulkEnrollments->get('77777777-7777-4777-8777-777777777777');

echo $enrollment->getState(), "\n";
# endregion sample
