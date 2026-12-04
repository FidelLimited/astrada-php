<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Stable, provider-agnostic failure category an integrator can branch on without
 * enumerating raw issuer codes.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum FailureReasonCategory: string
{
    case AUTHENTICATION_DECLINED = 'authentication_declined';
    case AUTHENTICATION_CANCELED = 'authentication_canceled';
    case CVC_CHECK_FAILED = 'cvc_check_failed';
    case CARD_DECLINED = 'card_declined';
    case CONTACT_ISSUER = 'contact_issuer';
    case CARD_BLOCKED = 'card_blocked';
    case TOO_MANY_ATTEMPTS = 'too_many_attempts';
    case NOT_SUPPORTED = 'not_supported';
    case TEMPORARY_ISSUE = 'temporary_issue';
    case PROCESSING_ERROR = 'processing_error';
}
