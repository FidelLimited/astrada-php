<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Who contacts the bank. `astrada`: Astrada reaches out to the bank, copying the
 * company and the card admin. `self`: the company emails the bank itself and
 * copies onboarding@astrada.co so Astrada can guide the setup.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum NetworkBulkEnrollmentOutreach: string
{
    case ASTRADA = 'astrada';
    case SELF = 'self';
}
