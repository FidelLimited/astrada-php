<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The state of the network bulk feed entity.
 *
 * > **Note**: The `failed` state is currently only applicable to VISA bulk feeds.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum NetworkBulkFeedState: string
{
    case SUBMITTED = 'submitted';
    case ACTIVE = 'active';
    case DEACTIVATED = 'deactivated';
    case FAILED = 'failed';
}
