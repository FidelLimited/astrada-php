<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The bulk likelihood grade your client saw for this BIN, as returned in `bulkLikelihood` by `POST /enrollment-methods`. Send it whenever that response had one. Leave it out (or send `unchecked`) only when the response had no `bulkLikelihood` because it could not be determined; the request is then stored as `unchecked`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BulkLikelihood: string
{
    case PROVEN = 'proven';
    case HIGH = 'high';
    case MEDIUM = 'medium';
    case LOW = 'low';
    case NONE = 'none';
    case UNCHECKED = 'unchecked';
}
