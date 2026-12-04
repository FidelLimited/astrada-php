<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The type of transaction.
 * - `debit`: Money sent (outflow).
 * - `credit`: Money received (inflow).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankTransactionType: string
{
    case DEBIT = 'debit';
    case CREDIT = 'credit';
}
