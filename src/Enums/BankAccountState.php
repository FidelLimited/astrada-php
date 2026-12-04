<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Current state of the bank account.
 * - `active`: The account is connected and functioning normally.
 * - `auth_required`: The account requires re-authentication.
 * - `disconnected`: The account has been disconnected from the provider.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankAccountState: string
{
    case ACTIVE = 'active';
    case AUTH_REQUIRED = 'auth_required';
    case DISCONNECTED = 'disconnected';
}
