<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\ReceiveWebhooks\TransactionTable;
use Astrada\Tests\Support\Cookbook;
use Astrada\Webhook\Webhooks;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

use function Astrada\Examples\ReceiveWebhooks\receiveDelivery;
use function Astrada\Examples\ReceiveWebhooks\webhookEndpoint;
use function Astrada\Examples\ReceiveWebhooks\work;

use const Astrada\Examples\ReceiveWebhooks\MAX_BODY_BYTES;

require_once Cookbook::EXAMPLES . '/01-receive-webhooks.php';

/**
 * examples/01-receive-webhooks.php: the same cases as the TypeScript, Python and Java recipe tests.
 * Receiving makes no API call, so no client is involved at all.
 */
final class Recipe01ReceiveWebhooksTest extends TestCase
{
    public function testVerifiesQueuesOnceAndTheWorkerKeepsTheNewest(): void
    {
        $stores = new TestStores();
        $body = self::transactionBody();
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created', 'msg_first');

        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers));
        // The same delivery again (a retry keeps its id): answered, not queued twice.
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers));
        self::assertCount(1, $stores->queued);
        self::assertSame(Cookbook::SUBACCOUNT, $stores->queued[0]->subaccountId);
        self::assertSame('msg_first', $stores->queued[0]->event->id);
        self::assertSame('transaction.created', $stores->queued[0]->event->type);

        // The work runs after the answer: the worker stores the transaction...
        $table = new TransactionTable();
        work($stores->queued[0], $table);
        $transactionId = json_decode($body, true)['id'];
        self::assertSame('PENDING', $table->rows[$transactionId]['status']);
        self::assertSame(12.34, $table->rows[$transactionId]['amount']);
        self::assertSame('USD', $table->rows[$transactionId]['currency']);
        // ...a newer update replaces it, and an older one arriving late does not.
        $newer = self::transactionBody(['status' => 'SETTLED', 'updatedAt' => '2026-11-29T10:00:00.000Z']);
        receiveDelivery($stores, Cookbook::SUBACCOUNT, $newer, Webhooks::signTestWebhook(Cookbook::secret(), $newer, 'transaction.updated'));
        work($stores->queued[1], $table);
        work($stores->queued[0], $table);
        self::assertSame('SETTLED', $table->rows[$transactionId]['status']);
    }

    public function testRefusesAChangedBodyAWrongSecretOrAStaleTimestamp(): void
    {
        $stores = new TestStores();
        $body = self::transactionBody();
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created');
        $oneByteChanged = str_replace('"PENDING"', '"PENDINH"', $body);
        self::assertSame(400, receiveDelivery($stores, Cookbook::SUBACCOUNT, $oneByteChanged, $headers));
        self::assertSame(400, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body,
            Webhooks::signTestWebhook(Cookbook::otherSecret(), $body, 'transaction.created')));
        $stale = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created', null, time() - 6 * 60);
        self::assertSame(400, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $stale));
        self::assertSame([], $stores->queued);
        self::assertSame([], $stores->kept);
    }

    public function testKeepsASignedBodyThatDoesNotFitItsTypeOrCannotBeRead(): void
    {
        $stores = new TestStores();
        $body = self::transactionBody();
        // A transaction body sent under the transaction message type.
        $mismatched = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transactionmessage.created', 'msg_mismatch');
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $mismatched));
        // A transaction body this SDK cannot read (updatedAt is not a time). PHP reads a number in
        // status as text, so the Python test's status 7 is readable here; a bad time is not.
        $unreadable = self::transactionBody(['updatedAt' => 'not a date']);
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $unreadable,
            Webhooks::signTestWebhook(Cookbook::secret(), $unreadable, 'transaction.created')));
        self::assertSame([], $stores->queued);
        self::assertCount(2, $stores->kept);
        self::assertSame($body, $stores->kept[0]->body);
        self::assertSame('msg_mismatch', $stores->kept[0]->headers['webhook-id']);
        self::assertStringStartsWith('unreadable', $stores->kept[1]->reason);
        self::assertStringContainsString('not a date', $stores->kept[1]->reason);
    }

    public function testASignedBodyThatIsNotJsonIsKeptAndAnswered204(): void
    {
        $stores = new TestStores();
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, 'not json',
            Webhooks::signTestWebhook(Cookbook::secret(), 'not json', 'transaction.created')));
        self::assertCount(1, $stores->kept);
        self::assertSame('not json', $stores->kept[0]->body);
        self::assertStringContainsString('not JSON', $stores->kept[0]->reason);
        self::assertSame([], $stores->queued);
    }

    public function testUnknownSubaccountIs404AndQueueFirstThenRecordSoACrashCannotLoseAnEvent(): void
    {
        $stores = new TestStores();
        $body = self::transactionBody();
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created', 'msg_retry');
        self::assertSame(404, receiveDelivery($stores, Cookbook::OTHER_SUBACCOUNT, $body, $headers));
        // The queue is down: nothing is recorded, so the retry is queued.
        $stores->queueDown = true;
        try {
            receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers);
            self::fail('expected the queue failure to be thrown');
        } catch (\RuntimeException $e) {
            self::assertSame('queue down', $e->getMessage());
        }
        self::assertSame([], $stores->steps);
        $stores->queueDown = false;
        // A crash between the two steps (recording fails after the job is queued). The retry is
        // queued again: a duplicate job, never a lost one.
        $stores->crashBeforeRecording = true;
        try {
            receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers);
            self::fail('expected the crash to be thrown');
        } catch (\RuntimeException $e) {
            self::assertSame('crashed before recording', $e->getMessage());
        }
        $stores->crashBeforeRecording = false;
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers));
        self::assertSame(['enqueue msg_retry', 'enqueue msg_retry', 'remember msg_retry'], $stores->steps);
        // Recorded now: a further retry is answered and not queued.
        self::assertSame(204, receiveDelivery($stores, Cookbook::SUBACCOUNT, $body, $headers));
        self::assertCount(2, $stores->queued);
    }

    public function testTheHttpEndpoint(): void
    {
        $stores = new TestStores();
        $body = self::transactionBody();
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created');
        $path = '/astrada/webhooks/' . Cookbook::SUBACCOUNT;
        self::assertSame(204, webhookEndpoint($stores, self::post($path, $headers, $body)));
        self::assertSame(400, webhookEndpoint($stores, self::post($path, $headers, $body . ' ')));
        self::assertSame(404, webhookEndpoint($stores, self::post('/somewhere/else', $headers, $body)));
        self::assertSame(404, webhookEndpoint($stores, self::post($path . '/more', $headers, $body)));
        self::assertSame(404, webhookEndpoint($stores, new ServerRequest('GET', $path, $headers)));
        // A body over the cap is refused before it is read (the stream throws if it is read); a
        // Content-Length that is negative or not a number is 400. Nothing queued.
        $unread = FnStream::decorate(Utils::streamFor(''), [
            'read' => static fn () => throw new \LogicException('the body was read'),
            'getContents' => static fn () => throw new \LogicException('the body was read'),
        ]);
        self::assertSame(413, webhookEndpoint($stores, self::post($path, ['Content-Length' => (string) (MAX_BODY_BYTES + 1)] + $headers, $unread)));
        self::assertSame(400, webhookEndpoint($stores, self::post($path, ['Content-Length' => '-1'] + $headers, $unread)));
        self::assertSame(400, webhookEndpoint($stores, self::post($path, ['Content-Length' => 'twelve'] + $headers, $unread)));
        // With no Content-Length, reading stops one byte past the cap.
        self::assertSame(413, webhookEndpoint($stores, self::post($path, $headers, str_repeat('x', MAX_BODY_BYTES + 1))));
        self::assertCount(1, $stores->queued);
        // The id comes back from the path with rawurldecode, the inverse of recipe 2's rawurlencode.
        $encoded = new TestStores(['customer 7/b' => Cookbook::secret()]);
        self::assertSame(204, webhookEndpoint($encoded, self::post('/astrada/webhooks/' . rawurlencode('customer 7/b'), $headers, $body)));
        self::assertSame('customer 7/b', $encoded->queued[0]->subaccountId);
        // The queue fails: 500, so Astrada sends it again. The failure is logged, here to a file.
        $log = tempnam(sys_get_temp_dir(), 'cookbook-log');
        $previous = ini_set('error_log', (string) $log);
        try {
            $stores->queueDown = true;
            $fresh = Webhooks::signTestWebhook(Cookbook::secret(), $body, 'transaction.created');
            self::assertSame(500, webhookEndpoint($stores, self::post($path, $fresh, $body)));
        } finally {
            ini_set('error_log', (string) $previous);
        }
        self::assertStringContainsString('webhook delivery not taken: RuntimeException', (string) file_get_contents((string) $log));
        unlink((string) $log);
        self::assertCount(1, $stores->queued);
    }

    /** @param array<string, string> $headers */
    private static function post(string $path, array $headers, string|StreamInterface $body): ServerRequest
    {
        return new ServerRequest('POST', 'http://127.0.0.1' . $path, $headers, is_string($body) ? Utils::streamFor($body) : $body);
    }

    /** @param array<string, mixed> $changes */
    private static function transactionBody(array $changes = []): string
    {
        return json_encode(Cookbook::transaction($changes), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
