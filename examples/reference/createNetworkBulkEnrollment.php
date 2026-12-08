<?php

/*
 * createNetworkBulkEnrollment: POST /network-bulk-enrollments
 * Create network bulk enrollment.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/createNetworkBulkEnrollment.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$enrollment = $client->networkBulkEnrollments->create([
    'subaccountId' => '11111111-1111-4111-8111-111111111111',
    'network' => 'MASTERCARD',
    'bin' => '55555555',
    'company' => ['legalName' => 'Lumen Freight, Inc.'],
    'cardAdmin' => ['name' => 'Jordan Reyes', 'email' => 'jordan.reyes@lumenfreight.example'],
    'outreach' => 'astrada',
    'consent' => ['accepted' => true, 'version' => 'kickoff-consent-v2'],
]);

echo $enrollment->getId(), ' ', $enrollment->getState(), "\n";
# endregion sample
