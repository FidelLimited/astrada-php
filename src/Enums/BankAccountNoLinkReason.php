<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Why this credit account has no card. Present ONLY while the account is still cardless; once any card links, the field disappears, so it can never contradict `cardIds`. See the identically-named field on the bank link response for the full meaning of each value.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankAccountNoLinkReason: string
{
    case BULK_CARD_OWNS_MASK = 'bulk_card_owns_mask';
    case MASK_AMBIGUOUS_ACCOUNTS = 'mask_ambiguous_accounts';
    case MASK_AMBIGUOUS_CARDS = 'mask_ambiguous_cards';
    case CARD_LINKED_ELSEWHERE = 'card_linked_elsewhere';
    case CARD_NOT_ATTACHABLE = 'card_not_attachable';
    case NO_INSTITUTION_ID = 'no_institution_id';
    case MASK_MATCHES_NO_PLAUSIBLE_CARD = 'mask_matches_no_plausible_card';
}
