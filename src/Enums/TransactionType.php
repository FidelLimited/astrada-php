<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Types provide additional information about the transaction message, describing the effect that it had on the customer account and the type of accounts affected. [Learn More](https://docs.astrada.co/docs/transaction-message)
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionType: string
{
    case DEBIT_01 = 'DEBIT_01';
    case DEBIT_02 = 'DEBIT_02';
    case DEBIT_19 = 'DEBIT_19';
    case CREDIT_01 = 'CREDIT_01';
    case CREDIT_02 = 'CREDIT_02';
    case CREDIT_08 = 'CREDIT_08';
    case INQUIRY_01 = 'INQUIRY_01';
    case TRANSFER_01 = 'TRANSFER_01';
    case ADMIN_01 = 'ADMIN_01';
    case ADMIN_02 = 'ADMIN_02';
}
