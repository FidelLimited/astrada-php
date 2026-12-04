<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * How the card was verified. `3DS`: the cardholder went through 3-D Secure. The other values
 * mean no 3-D Secure was done: the issuer or our provider did not ask for it, or your risk tier
 * let the card through (`AUTOMATIC_BYPASS`), Astrada staff verified it (`MANUAL_BYPASS`), or it
 * is a published test card (`TEST_CARD_BYPASS`).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardVerificationType: string
{
    case THREE_DS = '3DS';
    case AUTOMATIC_BYPASS = 'AUTOMATIC_BYPASS';
    case MANUAL_BYPASS = 'MANUAL_BYPASS';
    case TEST_CARD_BYPASS = 'TEST_CARD_BYPASS';
}
