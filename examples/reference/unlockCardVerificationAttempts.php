<?php

/*
 * unlockCardVerificationAttempts: POST /card-verifications/unlock
 * Unlock a card's verification attempt lockout.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/unlockCardVerificationAttempts.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$result = $client->cardVerifications->unlockAttempts(['cardId' => '22222222-2222-4222-8222-222222222222']);

echo 'unlocked: ', var_export($result->getUnlocked(), true), "\n";
# endregion sample
