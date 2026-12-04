<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The message to publish. `amount` is in minor units of the transaction's
 * currency; whether it is required depends on the type:
 * - `authorization`: an additional authorization that increases the hold.
 *   `amount` is required.
 * - `adjustment`: replaces the current hold with `amount` (the new total).
 *   `amount` is required. Rejected with `409` when nothing is on hold.
 * - `reversal`: releases `amount` from the hold. Defaults to the full
 *   remaining hold. Rejected with `409` when nothing is on hold or when
 *   `amount` exceeds the hold.
 * - `settlement`: clears `amount`, moving it from the hold to the settled
 *   amount. Defaults to the remaining hold; required when nothing is on
 *   hold.
 * - `refund`: negative settlement linked to this transaction. Nets into it
 *   while it is still PENDING or on accounts that correlate refunds;
 *   otherwise (the default for API-created accounts) a SETTLED transaction
 *   gets a separate refund transaction with its own `transaction.created`.
 *   Defaults to the settled amount; required when nothing has been settled.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum SimulationMessageType: string
{
    case AUTHORIZATION = 'authorization';
    case ADJUSTMENT = 'adjustment';
    case REVERSAL = 'reversal';
    case SETTLEMENT = 'settlement';
    case REFUND = 'refund';
}
