<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The banking data provider for this subscription.
 * - `PLAID`: Connected through Plaid.
 * - `MASTERCARD_US`: Connected through Mastercard Open Finance US. Sandbox only.
 * - `MASTERCARD_EU`: Connected through Mastercard Open Finance Europe. Sandbox only.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankSubscriptionProvider: string
{
    case PLAID = 'PLAID';
    case MASTERCARD_US = 'MASTERCARD_US';
    case MASTERCARD_EU = 'MASTERCARD_EU';
}
