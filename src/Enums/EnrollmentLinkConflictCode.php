<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * EnrollmentLinkConflictCode
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkConflictCode: string
{
    case ENROLLMENT_LINKS_NOT_ENABLED = 'ENROLLMENT_LINKS_NOT_ENABLED';
    case CARD_ENROLLMENT_OFF = 'CARD_ENROLLMENT_OFF';
    case BANK_ENROLLMENT_OFF = 'BANK_ENROLLMENT_OFF';
    case IDEMPOTENCY_KEY_IN_FLIGHT = 'IDEMPOTENCY_KEY_IN_FLIGHT';
}
