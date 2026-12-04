<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * - `open`: started and not yet completed.
 * - `completed`: the page reported the session's outcome.
 * - `expired`: an open session past `expiresAt`. It can no longer complete.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkSessionState: string
{
    case OPEN = 'open';
    case COMPLETED = 'completed';
    case EXPIRED = 'expired';
}
