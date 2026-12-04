<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The matching factor type.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMatchReasonType: string
{
    case AMOUNT = 'Amount';
    case DATE = 'Date';
    case MERCHANT = 'Merchant';
    case REFERENCE_ID = 'ReferenceId';
    case PRE_AUTH = 'PreAuth';
}
