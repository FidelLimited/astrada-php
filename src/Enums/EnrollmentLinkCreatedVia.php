<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * - `api`: `POST /enrollment-links` with `subaccounts:write`.
 * - `staff`: `POST /enrollment-links` with Astrada's `accounts:write`.
 * - `sdk`: `POST /subaccounts/{subaccountId}/team-link`, the route for the SDK's
 *   "Invite your team" ending.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkCreatedVia: string
{
    case API = 'api';
    case SDK = 'sdk';
    case STAFF = 'staff';
}
