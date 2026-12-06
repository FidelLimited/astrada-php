<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * BankTransactionDeletedReason
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankTransactionDeletedReason: string
{
    case PROVIDER_REMOVED = 'provider_removed';
    case DUPLICATE_RETIRED = 'duplicate_retired';
}
