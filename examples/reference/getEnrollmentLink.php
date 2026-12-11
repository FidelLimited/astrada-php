<?php

/*
 * getEnrollmentLink: GET /enrollment-links/{linkId}
 * Retrieve enrollment link.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getEnrollmentLink.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$link = $client->enrollmentLinks->get('55555555-5555-4555-8555-555555555555');

echo $link->getState(), ', used ', $link->getUses(), ' of ', $link->getMaxUses(), "\n";
# endregion sample
