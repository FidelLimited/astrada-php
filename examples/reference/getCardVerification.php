<?php

/*
 * getCardVerification: GET /card-verifications/3ds/{verificationId}
 * Retrieve 3DS verification.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getCardVerification.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$verification = $client->cardVerifications->get('44444444-4444-4444-8444-444444444444');

echo $verification->getState(), "\n";
# endregion sample
