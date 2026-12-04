<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * TransactionExpand
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionExpand: string
{
    case CARD_SUBSCRIPTION = 'cardSubscription';
    case CARD = 'card';
    case CARDHOLDER = 'cardholder';
}
