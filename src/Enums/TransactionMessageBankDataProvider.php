<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Open banking provider that observed the bank transaction. `mastercard-open-finance` appears once the Mastercard rail is enabled for the subaccount; the payload shape is identical across providers.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMessageBankDataProvider: string
{
    case PLAID = 'plaid';
    case MASTERCARD_OPEN_FINANCE = 'mastercard-open-finance';
}
