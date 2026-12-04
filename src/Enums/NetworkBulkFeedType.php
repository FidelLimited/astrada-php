<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The feed's delivery rail. Always set for `AMEX` (`GL`) and `MASTERCARD`
 * (`SMARTDATA`), and for a `VISA` feed created with an explicit type.
 *
 * `null` while a `VISA` feed created without a type is still discovering
 * its rail: it stays `submitted` and becomes `VBDS` or `VCF` (and
 * `active`) as soon as a VBDS connection or a VCF file confirms the rail.
 * The `networkbulkfeed.statechanged` webhook for that transition carries
 * the resolved value.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum NetworkBulkFeedType: string
{
    case GL = 'GL';
    case SMARTDATA = 'SMARTDATA';
    case VBDS = 'VBDS';
    case VCF = 'VCF';
}
