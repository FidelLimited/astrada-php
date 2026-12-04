<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Whether the provider is refreshing this bank on schedule (`NORMAL`), late (`DELAYED`) or not at all (`STOPPED`).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum InstitutionRefreshInterval: string
{
    case NORMAL = 'NORMAL';
    case DELAYED = 'DELAYED';
    case STOPPED = 'STOPPED';
}
