<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Whether the underlying failure is expected to clear on retry.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankLinkMintFailureKind: string
{
    case PERMANENT = 'permanent';
    case TRANSIENT = 'transient';
}
