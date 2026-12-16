<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * `cardholder` for a personal link, `team` for a team link. A `bank-setup` or `card-and-bank` link is always `cardholder`; with `team` it answers `400`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentLinkKind: string
{
    case CARDHOLDER = 'cardholder';
    case TEAM = 'team';
}
