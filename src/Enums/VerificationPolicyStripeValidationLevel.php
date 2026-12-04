<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Routes card verifications through Stripe at the specified risk tier when set.
 * `null` (or absent) routes through Astrada's default card check for the network.
 *
 * Tiers (increasing strictness):
 *   * `LOW`: internal-only; 3DS engaged only when risk/regulation requires it; issuer-unsupported
 *     soft declines are tolerated. Cannot be self-assigned via this endpoint.
 *   * `MEDIUM`: 3DS when the card provider's checks or regulation call for it; the standard tier
 *     to opt into.
 *   * `HIGH`: 3DS plus a transient authorization hold (no settled charge) and added fraud signals.
 *   * `HIGHEST`: 3DS challenge; if the issuer approves frictionlessly, a two-hold confirmation
 *     becomes a mandatory second factor. See the "HIGHEST Verification" guide.
 *
 * Network note: Visa uses Stripe at every set tier; Mastercard uses its network 3DS at all tiers and
 * engages Stripe only at `HIGHEST` (for the two-hold second factor).
 *
 * Resolution: the subaccount value is operative at request time; the account-level value is the
 * inheritance source applied when a subaccount is created, not a live fallback.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum VerificationPolicyStripeValidationLevel: string
{
    case HIGHEST = 'HIGHEST';
    case HIGH = 'HIGH';
    case MEDIUM = 'MEDIUM';
    case LOW = 'LOW';
}
