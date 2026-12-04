<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The health of the underlying aggregator connection backing this account. The account `state` above can read `active` while the connection has errored or needs re-auth, so this field can read "active but dead". Null if no subscription is linked.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankSubscriptionState: string
{
    case ACTIVE = 'active';
    case ERROR = 'error';
    case AUTH_REQUIRED = 'auth_required';
    case DISCONNECTED = 'disconnected';
}
