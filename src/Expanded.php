<?php

declare(strict_types=1);

namespace Astrada;

use Astrada\Model\Card;
use Astrada\Model\CardEmbedded;
use Astrada\Model\CardSubscription;
use Astrada\Model\CardSubscriptionEmbedded;
use Astrada\Model\Transaction;
use Astrada\Model\TransactionEmbedded;

/**
 * The related resources that `expand:` added to a resource, without reaching into `_embedded`:
 *
 *     $transaction = $client->transactions->get($id, expand: ['card', 'cardholder']);
 *     $card = Expanded::of($transaction)->getCard(); // an Astrada\Model\Card, or null
 *
 * | Resource | Getters |
 * |---|---|
 * | Model\Transaction | getCard(), getCardSubscription(), getCardholder() |
 * | Model\CardSubscription | getCard(), getCardholder() |
 * | Model\Card | getCardholder() |
 *
 * Each getter returns null when that resource was not asked for in `expand:`, or when it no longer
 * exists (a card whose subscriptions were all deleted, a card with no cardholder data). Each
 * expanded resource needs its own read scope: cards:read for the card, cardholder:read for the
 * cardholder, card-subscriptions:read for the card subscription.
 */
final class Expanded
{
    /**
     * The resource's expanded resources: its `_embedded` model, or an empty one when it has none,
     * so the getters can be called without a null check first.
     *
     * @return ($resource is Transaction ? TransactionEmbedded : ($resource is CardSubscription ? CardSubscriptionEmbedded : CardEmbedded))
     */
    public static function of(Transaction|CardSubscription|Card $resource): TransactionEmbedded|CardSubscriptionEmbedded|CardEmbedded
    {
        return match (true) {
            $resource instanceof Transaction => $resource->getEmbedded() ?? new TransactionEmbedded(),
            $resource instanceof CardSubscription => $resource->getEmbedded() ?? new CardSubscriptionEmbedded(),
            default => $resource->getEmbedded() ?? new CardEmbedded(),
        };
    }
}
