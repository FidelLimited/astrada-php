<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * State of the subscription. `active` and `pending` subscriptions are both considered enrolled in Astrada's
 * platform. A `pending` subscription is enrolled from a network roster while the card is still inactive at the
 * network (e.g. Mastercard Smart Data `I` status): it is customer-visible but has not yet received a
 * transaction. It exits only by promotion to `active` (a later roster `active` record or the card's first
 * clearing transaction), explicit deactivation, or expiry. Virtual cards are excluded from `pending` enrollment.
 *
 * `creating` and `deactivating` are short-lived. `creating` appears while a `cardholder-single` subscription is
 * being set up with the network; it then becomes `reqSCA` or `failed-to-create`. `deactivating` appears while
 * a `network-bulk` subscription is being ended with the network; it then becomes `deactivated`. When you read
 * either one, read the subscription again later. Neither can be used as a `state` filter.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum CardSubscriptionState: string
{
    case CREATING = 'creating';
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case DEACTIVATING = 'deactivating';
    case DEACTIVATED = 'deactivated';
    case EXPIRED = 'expired';
    case REQ_SCA = 'reqSCA';
    case FAILED_TO_CREATE = 'failed-to-create';
}
