<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * `requested` until a network bulk feed is registered with this enrollment's id,
 * then `feed-created`. Astrada does not set `cancelled` today. A kickoff that is never
 * followed by a feed keeps `requested`, also after its 90 days (see
 * `POST /network-bulk-enrollments`).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum NetworkBulkEnrollmentState: string
{
    case REQUESTED = 'requested';
    case FEED_CREATED = 'feed-created';
    case CANCELLED = 'cancelled';
}
