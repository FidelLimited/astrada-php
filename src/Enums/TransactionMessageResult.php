<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The issuer's decision on whether the transaction message is authorized.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum TransactionMessageResult: string
{
    case APPROVED = 'APPROVED';
    case DECLINED = 'DECLINED';
}
