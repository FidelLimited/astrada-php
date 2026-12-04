<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * EventType
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EventType: string
{
    case CARD_SUBSCRIPTION_CREATED = 'cardsubscription.created';
    case CARD_SUBSCRIPTION_UPDATED = 'cardsubscription.updated';
    case CARDHOLDER_UPDATED = 'cardholder.updated';
    case TRANSACTION_CREATED = 'transaction.created';
    case TRANSACTION_UPDATED = 'transaction.updated';
    case TRANSACTION_MESSAGE_CREATED = 'transactionmessage.created';
    case NETWORK_BULK_FEED_STATE_CHANGED = 'networkbulkfeed.statechanged';
    case ENRICHMENT_MERCHANT_CREATED = 'enrichment.merchant.created';
    case BANK_LINK_COMPLETED = 'banklink.completed';
    case BANK_ACCOUNT_STATE_CHANGED = 'bankaccount.state_changed';
    case BANK_TRANSACTION_CREATED = 'banktransaction.created';
    case BANK_TRANSACTION_DELETED = 'banktransaction.deleted';
    case TRANSACTION_MATCH_CREATED = 'transaction.match.created';
    case TRANSACTION_MATCH_DELETED = 'transaction.match.deleted';
}
