<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Whether the unified SDK offers network bulk-feed enrollment for
 * bulk-capable programs. In SDK v2 the bulk flow is the kickoff form, reached
 * from the program screen or the callout after the card number (SDK v1 shows a
 * bulk wizard). `suggested` offers it next to a connect-this-card-now option;
 * `forced` makes it the only path for bulk-capable cards; `off` skips bulk
 * routing entirely (direct card form).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentPolicyBulkEnrollment: string
{
    case OFF = 'off';
    case SUGGESTED = 'suggested';
    case FORCED = 'forced';
}
