<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The card's commercial classification, carried through from the BIN reference dataset.
 * More specific than `type`: it separates `FLEET`, `PURCHASING` and `GIFT` cards that
 * `type` reports as `COMMERCIAL` or `CORPORATE`, and it is populated for many BINs where
 * `type` is absent. `UNKNOWN` means the reference data does not classify the BIN; treat
 * it as "not determined", not as "consumer".
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardCategory: string
{
    case CONSUMER = 'CONSUMER';
    case BUSINESS = 'BUSINESS';
    case CORPORATE = 'CORPORATE';
    case FLEET = 'FLEET';
    case PURCHASING = 'PURCHASING';
    case GIFT = 'GIFT';
    case PREPAID = 'PREPAID';
    case SPECIALTY = 'SPECIALTY';
    case UNKNOWN = 'UNKNOWN';
}
