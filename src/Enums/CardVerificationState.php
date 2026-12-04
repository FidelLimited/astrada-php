<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Current Verification state
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardVerificationState: string
{
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case IN_PROGRESS = 'in-progress';
}
