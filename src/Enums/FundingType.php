<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The card funding type (e.g., prepaid, debit, credit)
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum FundingType: string
{
    case CREDIT = 'CREDIT';
    case DEBIT = 'DEBIT';
    case PREPAID = 'PREPAID';
}
