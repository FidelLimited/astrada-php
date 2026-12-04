<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The confidence level of the match.
 * - `HIGH`: Score >= 0.70
 * - `MEDIUM`: Score >= 0.50
 * - `LOW`: Score >= 0.20. Matches below `MEDIUM` have not been kept since June 2026.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMatchConfidence: string
{
    case HIGH = 'HIGH';
    case MEDIUM = 'MEDIUM';
    case LOW = 'LOW';
}
