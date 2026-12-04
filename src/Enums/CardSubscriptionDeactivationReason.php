<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Why a card subscription was deactivated, as given by the customer in the deactivation request.
 *
 * - `card_lost`: the cardholder lost the card.
 * - `card_stolen`: the card was stolen.
 * - `card_replaced`: the card was reissued or replaced with a new card number.
 * - `card_closed`: the issuer or bank closed the card or its account.
 * - `cardholder_offboarded`: the cardholder no longer works for the business.
 * - `organization_offboarded`: the business no longer uses your platform.
 * - `suspected_fraud`: the card is suspected of fraudulent use.
 * - `duplicate_enrollment`: the card was enrolled more than once.
 * - `no_longer_needed`: the card no longer needs to share data.
 * - `other`: any other reason.
 *
 * New values may be added later. Handle a value you don't recognize as `other`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardSubscriptionDeactivationReason: string
{
    case CARD_LOST = 'card_lost';
    case CARD_STOLEN = 'card_stolen';
    case CARD_REPLACED = 'card_replaced';
    case CARD_CLOSED = 'card_closed';
    case CARDHOLDER_OFFBOARDED = 'cardholder_offboarded';
    case ORGANIZATION_OFFBOARDED = 'organization_offboarded';
    case SUSPECTED_FRAUD = 'suspected_fraud';
    case DUPLICATE_ENROLLMENT = 'duplicate_enrollment';
    case NO_LONGER_NEEDED = 'no_longer_needed';
    case OTHER = 'other';
}
