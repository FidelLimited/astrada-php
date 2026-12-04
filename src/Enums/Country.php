<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Country
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum Country: string
{
    case USA = 'USA';
    case CAN = 'CAN';
    case IRL = 'IRL';
    case DEU = 'DEU';
    case CZE = 'CZE';
    case SWE = 'SWE';
    case NLD = 'NLD';
    case LTU = 'LTU';
    case GBR = 'GBR';
    case SVN = 'SVN';
    case LUX = 'LUX';
    case POL = 'POL';
    case SVK = 'SVK';
    case HUN = 'HUN';
    case ITA = 'ITA';
    case ROU = 'ROU';
    case FIN = 'FIN';
    case DNK = 'DNK';
    case MLT = 'MLT';
    case LVA = 'LVA';
    case GRC = 'GRC';
    case AUT = 'AUT';
    case HRV = 'HRV';
    case CHE = 'CHE';
    case NOR = 'NOR';
    case ISL = 'ISL';
    case FRA = 'FRA';
    case ESP = 'ESP';
    case ISR = 'ISR';
    case SMR = 'SMR';
    case VAT = 'VAT';
    case AND = 'AND';
    case GIB = 'GIB';
    case AUS = 'AUS';
    case NZL = 'NZL';
    case PRT = 'PRT';
    case BEL = 'BEL';
    case SGP = 'SGP';
}
