<?php

/*
 * Recipe 5: list a subaccount's cards with their current state.
 *
 * A card's state lives on its card subscription (active, pending, deactivated, expired, ...). A
 * card enrolled more than once has more than one subscription, so this reads every subscription
 * of the subaccount with its card embedded (one list, no call per card) and keeps one per card:
 * an active one first, then a pending one, else the newest.
 *
 * Scopes: card-subscriptions:read, and cards:read for the embedded card.
 * Environment: sandbox or production.
 *
 * Run it:  php examples/05-list-cards-with-state.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), ASTRADA_SUBACCOUNT_ID.
 */

declare(strict_types=1);

namespace Astrada\Examples\ListCardsWithState;

use Astrada\Client;
use Astrada\Expanded;
use Astrada\Model\CardSubscription;

// cookbook:start ranking
/** One card, as your page shows it. */
final class CardRow
{
    public function __construct(
        public readonly string $cardId,
        // Null when the subscription's card is missing or was deleted (Expanded::of() then has no card).
        public readonly ?string $last4,
        public readonly ?string $network,
        public readonly ?string $expiry,
        public readonly string $state,
        public readonly string $subscriptionId,
        public readonly string $enrolledAt,
    ) {
    }
}

/**
 * Higher wins when a card has several subscriptions. Other states, and states newer than this
 * code, rank 0.
 */
function rank(?string $state): int
{
    return match ($state) {
        'active' => 2,
        'pending' => 1,
        default => 0,
    };
}

function better(CardSubscription $candidate, CardSubscription $current): bool
{
    $byState = rank($candidate->getState()) - rank($current->getState());
    if ($byState !== 0) {
        return $byState > 0;
    }
    return $candidate->getCreatedAt() > $current->getCreatedAt();
}

// cookbook:end ranking
// cookbook:start cards-with-state
/**
 * Every card of the subaccount with the state of its current subscription.
 *
 * @return list<CardRow>
 */
function cardsWithState(Client $client, string $subaccountId): array
{
    /** @var array<string, CardSubscription> $byCard */
    $byCard = [];
    foreach ($client->cardSubscriptions->listAll(subaccountId: $subaccountId, expand: ['card'], limit: 100) as $subscription) {
        $cardId = (string) $subscription->getCardId();
        $current = $byCard[$cardId] ?? null;
        if ($current === null || better($subscription, $current)) {
            $byCard[$cardId] = $subscription;
        }
    }
    $rows = [];
    foreach ($byCard as $cardId => $subscription) {
        $card = Expanded::of($subscription)->getCard();
        $rows[] = new CardRow(
            cardId: (string) $cardId,
            last4: $card?->getLast4digits(),
            network: $card?->getNetwork(),
            expiry: $card?->getExpiryMonth() !== null && $card->getExpiryYear() !== null
                ? sprintf('%02d/%d', $card->getExpiryMonth(), $card->getExpiryYear()) : null,
            state: (string) $subscription->getState(),
            subscriptionId: (string) $subscription->getId(),
            enrolledAt: (string) $subscription->getCreatedAt()?->format(DATE_ATOM),
        );
    }
    return $rows;
}
// cookbook:end cards-with-state

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function clientFromEnv(): Client
{
    $environment = getenv('ASTRADA_ENVIRONMENT') ?: 'sandbox';
    if (!in_array($environment, ['sandbox', 'production'], true)) {
        stop('ASTRADA_ENVIRONMENT must be sandbox or production');
    }
    // Reads ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and ASTRADA_CLIENT_SECRET.
    return new Client(environment: $environment);
}

function requireEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        stop('Set ' . $name);
    }
    return $value;
}

function main(): void
{
    foreach (cardsWithState(clientFromEnv(), requireEnv('ASTRADA_SUBACCOUNT_ID')) as $row) {
        echo json_encode($row), "\n";
    }
}

// Run directly (php examples/05-list-cards-with-state.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
