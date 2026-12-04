<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The lifecycle stage of the bank movement, derived from its match pointer and settlement state.
 * - `posted`: Synced, not yet matched.
 * - `matched`: Paired to a card transaction without an early settlement of its own (e.g. connector off, or a below-HIGH match): the movement is represented by the card transaction's network settlement, and any standalone it previously emitted is netted to zero.
 * - `settled`: A bank-only movement settled standalone on the unified feed.
 * - `early_cleared`: A matched movement settled its card transaction early.
 * - `superseded`: A previously bank-only movement was retracted or corrected.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankTransactionStatus: string
{
    case POSTED = 'posted';
    case MATCHED = 'matched';
    case SETTLED = 'settled';
    case EARLY_CLEARED = 'early_cleared';
    case SUPERSEDED = 'superseded';
}
