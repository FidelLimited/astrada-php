<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The region of the issuing bank, derived from the issuer country. `EU` covers Europe
 * and `MEA` covers the Middle East & Africa. These are separate buckets; there is no
 * combined `EMEA` value. `UNKNOWN` means the issuer country is missing or not mapped
 * to a region; treat it as "not determined". It always matches the returned
 * `issuerCountry`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum IssuerRegion: string
{
    case NA = 'NA';
    case LATAM = 'LATAM';
    case EU = 'EU';
    case APAC = 'APAC';
    case MEA = 'MEA';
    case UNKNOWN = 'UNKNOWN';
}
