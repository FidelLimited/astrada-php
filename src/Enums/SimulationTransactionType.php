<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The first message of the new transaction.
 * - `authorization`: publishes an authorization request, creating a
 *   `PENDING` transaction with `amount` on hold.
 * - `settlement`: publishes a clearing with no prior authorization,
 *   creating a `SETTLED` transaction with `amount` settled and nothing on
 *   hold. A later `authorization` step on the transaction joins it.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum SimulationTransactionType: string
{
    case AUTHORIZATION = 'authorization';
    case SETTLEMENT = 'settlement';
}
