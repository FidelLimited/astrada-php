<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * EnrollmentLinkCreateValidationProblemCode
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkCreateValidationProblemCode: string
{
    case LINK_NAME_NOT_ALLOWED = 'LINK_NAME_NOT_ALLOWED';
    case BANK_COUNTRY_NOT_AVAILABLE = 'BANK_COUNTRY_NOT_AVAILABLE';
    case IDEMPOTENCY_KEY_INVALID = 'IDEMPOTENCY_KEY_INVALID';
}
