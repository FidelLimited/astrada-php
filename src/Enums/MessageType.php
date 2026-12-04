<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The type of operation this transaction message represents. [Learn More](https://docs.astrada.co/docs/transaction-message)
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum MessageType: string
{
    case AUTH_ADVC = 'AUTH_ADVC';
    case AUTH_REQU = 'AUTH_REQU';
    case FINL_ADVC = 'FINL_ADVC';
    /**
     * @deprecated True
     */
    case CBCK_ADVC = 'CBCK_ADVC';
    case FINL_REQU = 'FINL_REQU';
}
