<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The identifier of the next step the client should execute. `null` when
 * the verification has no follow-up step; typically because the issuer
 * supports frictionless authentication, or because the card did not
 * require interactive 3DS. When `null`, `state` will be `completed` on the
 * creation response and clients should not call any `/steps/...` endpoint.
 *
 * On retrieved/listed verifications, `currentStepId` is also `null` with
 * `state: failed` when the card was declined synchronously at creation
 * (the creation call returned `400`, and the attempt is persisted as a
 * failed verification with its `failureReason`).
 *
 * For the HIGHEST tier, a frictionless 3DS outcome does NOT complete the
 * verification: it returns `stripe-holds-pending` (the cardholder must
 * initiate two small verification holds via `/steps/place-holds`), which
 * then advances to `stripe-amount-confirm` (the cardholder reads the two
 * amounts back via `/steps/amount-confirm`).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardVerificationStepId: string
{
    case FINGERPRINT = 'fingerprint';
    case CHALLENGE = 'challenge';
    case STRIPE_3DS = 'stripe-3ds';
    case STRIPE_HOLDS_PENDING = 'stripe-holds-pending';
    case STRIPE_AMOUNT_CONFIRM = 'stripe-amount-confirm';
}
