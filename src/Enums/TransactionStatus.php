<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * A semantic understanding of the state of the transaction within the transaction lifecycle. `VOIDED` is not final: a clearing can still arrive after a full reversal, and the transaction then moves to `SETTLED` at the cleared amount. [Learn More](https://docs.astrada.co/docs/transaction)
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionStatus: string
{
    case PENDING = 'PENDING';
    case VOIDED = 'VOIDED';
    case DECLINED = 'DECLINED';
    case SETTLED = 'SETTLED';
}
