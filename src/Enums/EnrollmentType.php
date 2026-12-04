<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The flow that led to the creation of the card subscription. `cardholder-single` refers to enrollments where cardholders themselves are responsible for inputting card data and where a single card is attempted at a time. `network-bulk` refers to enrollments where card data will be captured by Astrada using network data sources (eg Mastercard Smart Data) and where many cards may be attempted at once. `bank-feed` refers to cards materialized from a bank connection (e.g. American Express via the hosted bank-linking flow); the bank-side analog of `network-bulk`, with `bankAccountId` as the back-reference. A `cardholder-single` Visa or Mastercard subscription becomes `network-bulk`, keeping its id, when the same card later arrives in a network bulk feed on its subaccount; it can then no longer be deactivated with `PATCH`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentType: string
{
    case CARDHOLDER_SINGLE = 'cardholder-single';
    case NETWORK_BULK = 'network-bulk';
    case BANK_FEED = 'bank-feed';
}
