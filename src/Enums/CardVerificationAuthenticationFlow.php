<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The 3DS authentication flow attested by the issuer, surfaced at the terminal state.
 * `challenge` = the cardholder actively authenticated; `frictionless` = the issuer approved
 * without interaction; `null` = 3DS was not engaged (e.g. a low-risk automatic skip).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardVerificationAuthenticationFlow: string
{
    case CHALLENGE = 'challenge';
    case FRICTIONLESS = 'frictionless';
}
