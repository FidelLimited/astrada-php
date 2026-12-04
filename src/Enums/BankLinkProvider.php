<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Open-banking provider to create the link on. Omitted, the subaccount's configured default applies (system default: `plaid`). A provider outside the subaccount's configured allowlist, or one not enabled on the platform, is rejected with `400`. The provider is fixed at creation: every later operation on the link uses the value it was created with.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankLinkProvider: string
{
    case PLAID = 'plaid';
    case MASTERCARD = 'mastercard';
}
