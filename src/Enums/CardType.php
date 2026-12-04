<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The card type (e.g., COMMERCIAL, CORPORATE, CONSUMER, SMALL_BUSINESS )
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardType: string
{
    case COMMERCIAL = 'COMMERCIAL';
    case CORPORATE = 'CORPORATE';
    case CONSUMER = 'CONSUMER';
    case SMALL_BUSINESS = 'SMALL_BUSINESS';
}
