<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The source of this transaction.
 * - `PLAID`: Synced from a connected financial institution via Plaid.
 * - `UPLOAD`: Imported from a manually uploaded bank statement.
 * - `MASTERCARD_US`: Synced from a connected financial institution via Mastercard Open Finance US. Sandbox only.
 * - `MASTERCARD_EU`: Synced from a connected financial institution via Mastercard Open Finance Europe. Sandbox only.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankTransactionSource: string
{
    case PLAID = 'PLAID';
    case UPLOAD = 'UPLOAD';
    case MASTERCARD_US = 'MASTERCARD_US';
    case MASTERCARD_EU = 'MASTERCARD_EU';
}
