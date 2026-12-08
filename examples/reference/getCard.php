<?php

/*
 * getCard: GET /cards/{cardId}
 * Retrieve card.
 *
 * The "PHP SDK" sample on this operation's docs.astrada.co API reference page: the page shows the
 * part between the region markers. The ids are samples; use your own.
 *
 * Run it:  php examples/reference/getCard.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET (sandbox credentials).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

# region sample
$client = new \Astrada\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables

$card = $client->cards->get('22222222-2222-4222-8222-222222222222');

echo $card->getNetwork(), ' ending ', $card->getLast4digits(), "\n";
# endregion sample
