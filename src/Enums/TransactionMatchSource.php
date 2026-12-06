<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The bank data provider the transaction came from.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMatchSource: string
{
    case PLAID = 'Plaid';
    case UPLOAD = 'Upload';
    case MASTERCARD_US = 'MastercardUs';
    case MASTERCARD_EU = 'MastercardEu';
}
