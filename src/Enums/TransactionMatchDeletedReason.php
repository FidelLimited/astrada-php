<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * TransactionMatchDeletedReason
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMatchDeletedReason: string
{
    case BANK_TRANSACTION_RETIRED = 'bank_transaction_retired';
    case REMATCH_SUPERSEDED = 'rematch_superseded';
}
