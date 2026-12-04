<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The normalized type of bank account. (Correction: the service has always returned normalized values; the previous `depository`/`credit` enum understated live behavior. Codegen consumers should regenerate.)
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankAccountType: string
{
    case CHECKING = 'checking';
    case SAVINGS = 'savings';
    case PREPAID = 'prepaid';
    case CREDIT = 'credit';
    case LOAN = 'loan';
    case INVESTMENT = 'investment';
    case OTHER = 'other';
}
