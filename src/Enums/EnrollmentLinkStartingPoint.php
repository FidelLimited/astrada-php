<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * What the link connects, and where the hosted page starts:
 *
 * - `card`: a person enrolls their own card.
 * - `bank-setup`: an admin connects the company's bank. The page opens on the bank step
 *   and takes no card. The subaccount's `enrollmentPolicy.bankEnrollment` must be `on`.
 * - `card-and-bank`: an admin connects a company card and its bank. The page asks for the
 *   card's first digits, connects the bank that issued it, then offers to enroll the card,
 *   which the admin can skip. Card enrollment must not be off, and `bankEnrollment` must
 *   be `on`.
 *
 * Any other value answers `400`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkStartingPoint: string
{
    case CARD = 'card';
    case BANK_SETUP = 'bank-setup';
    case CARD_AND_BANK = 'card-and-bank';
}
