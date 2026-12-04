<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Always `sdk-unified`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum ConsentChannel: string
{
    case SDK_UNIFIED = 'sdk-unified';
    case SDK_LEGACY = 'sdk-legacy';
    case API = 'api';
}
