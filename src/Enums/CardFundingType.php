<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * How the card is funded, carried through from the BIN reference dataset. Broader than
 * `fundingType`: it separates `CHARGE` cards (which `fundingType` reports as `CREDIT`)
 * and `GIFT` cards (which `fundingType` reports as `PREPAID` or `DEBIT`). `UNKNOWN` means
 * the reference data does not classify the BIN.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardFundingType: string
{
    case CREDIT = 'CREDIT';
    case CHARGE = 'CHARGE';
    case DEBIT = 'DEBIT';
    case PREPAID = 'PREPAID';
    case GIFT = 'GIFT';
    case UNKNOWN = 'UNKNOWN';
}
