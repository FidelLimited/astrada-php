<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The rail that processed this payment. `OPEN_BANKING` marks a message built from a bank posting whose card network isn't known (the concrete provider is in `bankData.provider`). Not every bank-built message carries it; see [Bank-only transactions](https://docs.astrada.co/docs/bank-linking-webhooks-and-events#bank-only-transactions).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionNetwork: string
{
    case VISA = 'VISA';
    case MASTERCARD = 'MASTERCARD';
    case AMEX = 'AMEX';
    case OPEN_BANKING = 'OPEN_BANKING';
}
