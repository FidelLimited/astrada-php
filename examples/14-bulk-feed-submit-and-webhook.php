<?php

/*
 * Recipe 14: submit a network bulk feed, hear when its state changes, and read its results.
 *
 * With bulk enrollment the card network sends Astrada a company's cards on a schedule. You
 * register the company's program as a network bulk feed on a subaccount; the feed starts
 * `submitted`, and Astrada sends `networkbulkfeed.statechanged` when it moves on: `active` once
 * cards arrive, `failed` (Visa only) with an `errorReason`, or later `deactivated`. This:
 * - submits the feed, and on a 409 (the feed exists already) finds the existing one and uses it,
 *   so submitting again is safe. The SDK sends an Idempotency-Key with the create and retries it
 *   under that key, so do not wrap it in a retry loop of your own. A 409 with code
 *   IDEMPOTENCY_KEY_IN_FLIGHT is not a duplicate feed: the first attempt may still be running, so
 *   it is thrown for you to try again later;
 * - handles `networkbulkfeed.statechanged` as a step of recipe 1's worker: recipe 1 receives,
 *   checks and queues the delivery, then this reads the feed again and its cards. Add
 *   `networkbulkfeed.statechanged` to the event types of recipe 2's webhook;
 * - reads the results: the feed's state now (the event says what changed; a later event may
 *   have moved it on) and its card subscriptions counted by state.
 *
 * In the sandbox, play the network with the bulk feed simulation: see "Test bulk enrollment in
 * the sandbox" and the sandbox test recipes page. This recipe uses only calls that also work in
 * production.
 *
 * Scopes: network-bulk-feeds:write (submit), network-bulk-feeds:read, card-subscriptions:read.
 * Environment: sandbox or production.
 *
 * Run it:  php examples/14-bulk-feed-submit-and-webhook.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), ASTRADA_SUBACCOUNT_ID, FEED_NETWORK (VISA,
 *          MASTERCARD or AMEX) and FEED_NETWORK_REFERENCE (the company's reference at that
 *          network: a Visa RPIC such as 1_123_45_6789, a Mastercard Delivery ID such as
 *          G1234567, an Amex Recipient ID such as R123456).
 */

declare(strict_types=1);

namespace Astrada\Examples\BulkFeedSubmitAndWebhook;

use Astrada\Client;
use Astrada\Exceptions\ConflictException;
use Astrada\Exceptions\IdempotencyKeyInFlightException;
use Astrada\Model\NetworkBulkFeeds;
use Astrada\Webhook\WebhookEvent;

// cookbook:start submit
/**
 * Creates the feed, or finds the one that exists already (409). Returns [feed, created].
 *
 * @param array{network: string, networkReference: string, subaccountId: string, type?: string} $params
 * @return array{0: NetworkBulkFeeds, 1: bool}
 */
function submitBulkFeed(Client $client, array $params): array
{
    try {
        return [$client->networkBulkFeeds->create($params), true];
    } catch (IdempotencyKeyInFlightException $inFlight) {
        throw $inFlight; // still running after the SDK's retries: not a duplicate feed. Try again later.
    } catch (ConflictException $conflict) {
        // 409: a feed for this network reference exists. Use it when it is on this subaccount.
        foreach ($client->networkBulkFeeds->listAll(networkReference: $params['networkReference'],
            subaccountId: $params['subaccountId']) as $feed) {
            if ($feed->getNetwork() === $params['network']) {
                return [$feed, false];
            }
        }
        throw $conflict; // it exists, but not on this subaccount: a person needs to look
    }
}
// cookbook:end submit

// cookbook:start feed-results
/** What a feed has done so far. */
final class FeedResults
{
    /** @param array<string, int> $subscriptionsByState */
    public function __construct(
        public readonly string $feedId,
        public readonly string $state,
        public readonly ?string $type,
        // Why it failed, when `state` is `failed` (Visa only).
        public readonly ?string $errorReason,
        // The card subscriptions the feed made, counted by their state.
        public array $subscriptionsByState = [],
    ) {
    }
}

// cookbook:end feed-results
// cookbook:start results
/** Reads the feed as it is now, and counts its card subscriptions by state. */
function readFeedResults(Client $client, string $feedId): FeedResults
{
    $feed = $client->networkBulkFeeds->get($feedId);
    $results = new FeedResults((string) $feed->getId(), (string) $feed->getState(), $feed->getType(), $feed->getErrorReason());
    foreach ($client->cardSubscriptions->listAll(networkBulkFeedId: $feedId, limit: 100) as $subscription) {
        $state = (string) $subscription->getState();
        $results->subscriptionsByState[$state] = ($results->subscriptionsByState[$state] ?? 0) + 1;
    }
    return $results;
}
// cookbook:end results

// cookbook:start on-event
/**
 * The worker step for `networkbulkfeed.statechanged`: call it from recipe 1's work() with its job
 * ($job->event is the verified event). Returns the feed's results, or null for another event
 * type. Safe to repeat.
 *
 * @param object{event: WebhookEvent} $job
 * @param callable(FeedResults, array{oldState: string, newState: string}): void $report
 */
function onBulkFeedEvent(Client $client, object $job, callable $report): ?FeedResults
{
    $event = $job->event;
    if ($event->type !== 'networkbulkfeed.statechanged' || !is_array($event->raw)) {
        return null;
    }
    $feedId = $event->raw['id'] ?? null;
    if (!is_string($feedId)) {
        return null;
    }
    $results = readFeedResults($client, $feedId);
    $state = static fn (mixed $value): string => is_scalar($value) ? (string) $value : 'null';
    $report($results, ['oldState' => $state($event->raw['oldState'] ?? null), 'newState' => $state($event->raw['newState'] ?? null)]);
    return $results;
}
// cookbook:end on-event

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
    $network = requireEnv('FEED_NETWORK');
    if (!in_array($network, ['VISA', 'MASTERCARD', 'AMEX'], true)) {
        stop('FEED_NETWORK must be VISA, MASTERCARD or AMEX');
    }
    $client = clientFromEnv();
    [$feed, $created] = submitBulkFeed($client, [
        'network' => $network,
        'networkReference' => requireEnv('FEED_NETWORK_REFERENCE'),
        'subaccountId' => requireEnv('ASTRADA_SUBACCOUNT_ID'),
    ]);
    echo $created ? 'submitted' : 'already there', ' ', $feed->getId(), ' ', $feed->getState(), "\n";
    // The state changes later; recipe 1 receives the event and onBulkFeedEvent reads the results.
    echo json_encode(readFeedResults($client, (string) $feed->getId())), "\n";
}

// Run directly (php examples/14-bulk-feed-submit-and-webhook.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
