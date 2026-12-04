<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * - `active`: sessions can start.
 * - `used`: a personal link whose session completed something.
 * - `revoked`: revoked with `POST /enrollment-links/{linkId}/revoke` or by deleting its
 *   subaccount. Team links revoked by the former five-active-link limit on
 *   `POST /subaccounts/{subaccountId}/team-link` stay revoked.
 * - `expired`: an active link past `expiresAt`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkState: string
{
    case ACTIVE = 'active';
    case USED = 'used';
    case REVOKED = 'revoked';
    case EXPIRED = 'expired';
}
