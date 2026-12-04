<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The card network that processes payments for this card. `null` occurs only on
 * bank-derived cards whose institution cannot reveal the network from bank data, until
 * the card is PAN-enrolled (upgrade-in-place).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum Network: string
{
    case VISA = 'visa';
    case MASTERCARD = 'mastercard';
    case AMEX = 'amex';
}
