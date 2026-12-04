<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Current state of the bank link.
 * - `pending`: The link has been created and is awaiting user enrollment.
 * - `completed`: The user has successfully connected their bank account.
 * - `expired`: The link has expired without being completed.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankLinkState: string
{
    case PENDING = 'pending';
    case COMPLETED = 'completed';
    case EXPIRED = 'expired';
}
