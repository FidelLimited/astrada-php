<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\BulkFeedSubmitAndWebhook\FeedResults;
use Astrada\Examples\ReceiveWebhooks\WebhookJob;
use Astrada\Exceptions\ConflictException;
use Astrada\Exceptions\IdempotencyKeyInFlightException;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use Astrada\Webhook\WebhookEvent;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\BulkFeedSubmitAndWebhook\onBulkFeedEvent;
use function Astrada\Examples\BulkFeedSubmitAndWebhook\readFeedResults;
use function Astrada\Examples\BulkFeedSubmitAndWebhook\submitBulkFeed;
use function Astrada\Examples\ReceiveWebhooks\receiveDelivery;

require_once Cookbook::EXAMPLES . '/01-receive-webhooks.php';
require_once Cookbook::EXAMPLES . '/14-bulk-feed-submit-and-webhook.php';

/** examples/14-bulk-feed-submit-and-webhook.php: the same cases as the other SDKs' recipe tests. */
final class Recipe14BulkFeedSubmitAndWebhookTest extends TestCase
{
    private const FEED = '00000000-0000-4000-8000-0000000000f1';
    private const FEED_PARAMS = ['network' => 'VISA', 'type' => 'VCF', 'networkReference' => '1_123_45_6789',
        'subaccountId' => Cookbook::SUBACCOUNT];
    private const CONFLICT = ['title' => 'Conflict', 'detail' => 'The network bulk feed already exists'];
    private const IN_FLIGHT = ['title' => 'Conflict', 'detail' => 'A request with this Idempotency-Key is still in progress.',
        'code' => 'IDEMPOTENCY_KEY_IN_FLIGHT'];

    public function testSubmitsOnceAndA409FindsTheExistingFeed(): void
    {
        $fresh = new MockApi();
        $fresh->respond('createNetworkBulkFeed', handler: static fn (MockCall $call): array => [201, self::feedBody((array) $call->body)]);
        [$feed, $created] = submitBulkFeed($fresh->client, self::FEED_PARAMS);
        self::assertSame([true, 'submitted'], [$created, $feed->getState()]);
        self::assertSame(['createNetworkBulkFeed'], $fresh->operations());
        self::assertEquals(self::FEED_PARAMS, $fresh->calls[0]->body);

        $again = new MockApi();
        $again->respond('createNetworkBulkFeed', 409, self::CONFLICT);
        $again->respond('listNetworkBulkFeeds', 200, Cookbook::page('networkBulkFeeds', [self::feedBody(['state' => 'active'])]));
        [$feed, $created] = submitBulkFeed($again->client, self::FEED_PARAMS);
        self::assertSame([false, self::FEED, 'active'], [$created, $feed->getId(), $feed->getState()]);
        self::assertSame(['createNetworkBulkFeed', 'listNetworkBulkFeeds'], $again->operations());
        self::assertSame('1_123_45_6789', $again->calls[1]->query('networkReference'));
        self::assertSame(Cookbook::SUBACCOUNT, $again->calls[1]->query('subaccountId'));

        $elsewhere = new MockApi();
        $elsewhere->respond('createNetworkBulkFeed', 409, self::CONFLICT);
        $elsewhere->respond('listNetworkBulkFeeds', 200, Cookbook::page('networkBulkFeeds', []));
        $this->expectException(ConflictException::class);
        submitBulkFeed($elsewhere->client, self::FEED_PARAMS);
    }

    public function testTheCreateCarriesAnIdempotencyKeyAndA409InFlightIsThrown(): void
    {
        $fresh = new MockApi();
        $fresh->respond('createNetworkBulkFeed', handler: static fn (MockCall $call): array => [201, self::feedBody((array) $call->body)]);
        submitBulkFeed($fresh->client, self::FEED_PARAMS);
        self::assertNotSame('', $fresh->calls[0]->headers['idempotency-key'] ?? '', 'the SDK sends a key with the create');

        $busy = new MockApi();
        $busy->respond('createNetworkBulkFeed', 409, self::IN_FLIGHT);
        try {
            submitBulkFeed($busy->client, self::FEED_PARAMS);
            self::fail('expected IdempotencyKeyInFlightException');
        } catch (IdempotencyKeyInFlightException $e) {
            self::assertSame('IDEMPOTENCY_KEY_IN_FLIGHT', $e->getErrorCode());
        }
        // Thrown, not looked up as a duplicate feed.
        self::assertSame(['createNetworkBulkFeed'], $busy->operations());

        // With the SDK's own retries on (the default), the create is sent again under the same key
        // first, and only then thrown: no retry loop of your own.
        $retried = new MockApi(['retries' => null]);
        $retried->respond('createNetworkBulkFeed', 409, self::IN_FLIGHT);
        try {
            submitBulkFeed($retried->client, self::FEED_PARAMS);
            self::fail('expected IdempotencyKeyInFlightException');
        } catch (IdempotencyKeyInFlightException) {
        }
        self::assertSame(['createNetworkBulkFeed', 'createNetworkBulkFeed', 'createNetworkBulkFeed'], $retried->operations());
        $keys = array_unique(array_map(static fn (MockCall $call): string => $call->headers['idempotency-key'], $retried->calls));
        self::assertCount(1, $keys);
    }

    public function testRecipe1ReceivesTheEventAndTheWorkerStepReadsTheResults(): void
    {
        $base = Cookbook::recorded('GET_card-subscriptions.200.json')['_embedded']['cardSubscriptions'][0];
        unset($base['_embedded']);
        $subs = static function (array $states) use ($base): array {
            $items = [];
            foreach ($states as $i => $state) {
                $items[] = array_replace($base, ['id' => '00000000-0000-4000-8000-00000000010' . $i, 'state' => $state,
                    'networkBulkFeedId' => self::FEED, 'enrollmentType' => 'network-bulk']);
            }
            return $items;
        };
        $api = new MockApi();
        $api->respond('getNetworkBulkFeed', 200, self::feedBody(['state' => 'active', 'updatedAt' => '2026-12-01T09:00:00.000Z']));
        $api->respond('listCardSubscriptions', handler: static fn (MockCall $call): array => $call->query('offset') === '2'
            ? [200, Cookbook::page('cardSubscriptions', $subs(['pending']))]
            : [200, Cookbook::page('cardSubscriptions', $subs(['active', 'active']),
                '/card-subscriptions?networkBulkFeedId=' . self::FEED . '&limit=100&offset=2')]);
        $stores = new TestStores();
        // The statechanged body, as the API reference's example has it (ids made up).
        $body = json_encode(['_links' => ['self' => ['href' => '/network-bulk-feeds/' . self::FEED]], 'id' => self::FEED,
            'subaccountId' => Cookbook::SUBACCOUNT, 'network' => 'VISA', 'networkReference' => '1_123_45_6789',
            'type' => 'VCF', 'oldState' => 'submitted', 'newState' => 'active',
            'createdAt' => '2026-11-30T10:00:00.000Z', 'updatedAt' => '2026-12-01T09:00:00.000Z'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'networkbulkfeed.statechanged', 'msg_feed');
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers));
        self::assertCount(1, $stores->queued);
        self::assertSame([], $api->calls, 'receiving makes no API call');

        $reports = [];
        $results = onBulkFeedEvent($api->client, $stores->queued[0], static function (FeedResults $r, array $change) use (&$reports): void {
            $reports[] = [$r, $change];
        });
        self::assertEquals(new FeedResults(self::FEED, 'active', 'VCF', null, ['active' => 2, 'pending' => 1]), $results);
        self::assertSame(['oldState' => 'submitted', 'newState' => 'active'], $reports[0][1]);
        self::assertSame(['getNetworkBulkFeed', 'listCardSubscriptions', 'listCardSubscriptions'], $api->operations());
        self::assertSame('/network-bulk-feeds/' . self::FEED, $api->calls[0]->path);
        self::assertSame(self::FEED, $api->calls[1]->query('networkBulkFeedId'));
        self::assertSame('100', $api->calls[1]->query('limit'));

        // Another event type is not this step's: nothing read.
        $queued = $stores->queued[0]->event;
        $other = new WebhookJob(Cookbook::SUBACCOUNT, new WebhookEvent($queued->id, 'transaction.created', $queued->timestamp, $queued->raw, $queued->raw));
        self::assertNull(onBulkFeedEvent($api->client, $other, static function (): void {
        }));
        self::assertCount(3, $api->calls);
    }

    public function testAFailedVisaFeedReadsItsReason(): void
    {
        $reason = 'Starter data ingestion failed: invalid RPIC configuration';
        $api = new MockApi();
        $api->respond('getNetworkBulkFeed', 200, self::feedBody(['state' => 'failed', 'type' => null, 'errorReason' => $reason]));
        $api->respond('listCardSubscriptions', 200, Cookbook::page('cardSubscriptions', []));
        self::assertEquals(new FeedResults(self::FEED, 'failed', null, $reason, []), readFeedResults($api->client, self::FEED));
        self::assertSame(['getNetworkBulkFeed', 'listCardSubscriptions'], $api->operations());
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function feedBody(array $fields = []): array
    {
        return array_replace([
            '_links' => ['self' => ['href' => '/network-bulk-feeds/' . self::FEED]], 'id' => self::FEED,
            'subaccountId' => Cookbook::SUBACCOUNT, 'network' => 'VISA', 'networkReference' => '1_123_45_6789',
            'state' => 'submitted', 'type' => 'VCF', 'panFormat' => 'encrypted',
            'createdAt' => '2026-11-30T10:00:00.000Z', 'updatedAt' => '2026-11-30T10:00:00.000Z',
        ], $fields);
    }
}
