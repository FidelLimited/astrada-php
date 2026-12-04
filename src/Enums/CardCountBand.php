<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Optional. The estimated number of cards in the program, as a band. An estimate helps the bank size the file.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardCountBand: string
{
    case BAND_1_50 = '1-50';
    case BAND_51_250 = '51-250';
    case BAND_251_1000 = '251-1000';
    case BAND_1001_5000 = '1001-5000';
    case BAND_5001_25000 = '5001-25000';
    case BAND_25000_PLUS = '25000+';
}
