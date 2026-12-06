<?php

/*
 * Recipe 1: receive Astrada webhooks, check they come from Astrada, and skip repeats.
 *
 * An HTTP endpoint for webhook deliveries. Each delivery is checked against the secret of the
 * webhook it was sent for, put on your queue unless its delivery id was seen before, recorded by
 * that id, and answered with 204 straight away. A worker takes the events off the queue and does
 * the work after the answer.
 *
 * Scopes: none. Receiving a delivery makes no API call. (Registering the webhook needs
 * webhooks:write: see 02-register-webhook-per-subaccount.php.)
 * Environment: sandbox or production. A delivery does not say which; the secret it was signed with
 * does, so use the secrets of the environment you registered in.
 *
 * Run it:  php examples/01-receive-webhooks.php
 *          (starts PHP's built-in web server with this file answering every request; in your app,
 *          call webhookEndpoint() from your route)
 * Needs:   PORT (default 3000). The demo reads the webhook secrets from .astrada-webhooks.json, the
 *          file recipe 2's demo writes; your app reads them from where it saved them. No API
 *          credentials: checking a delivery needs only its webhook's secret.
 */

declare(strict_types=1);

namespace Astrada\Examples\ReceiveWebhooks;

use Astrada\Exceptions\WebhookEventTypeMismatchException;
use Astrada\Exceptions\WebhookNotJsonException;
use Astrada\Exceptions\WebhookVerificationException;
use Astrada\Model\Transaction;
use Astrada\Webhook\WebhookEvent;
use Astrada\Webhook\Webhooks;
use GuzzleHttp\Psr7\ServerRequest;
use Psr\Http\Message\ServerRequestInterface;

// cookbook:start job-types
/** One verified event, as it waits on your queue. */
final class WebhookJob
{
    public function __construct(
        public readonly string $subaccountId,
        public readonly WebhookEvent $event,
    ) {
    }
}

/** A delivery signed by Astrada that the SDK could not read. Kept for a person to look at. */
final class KeptDelivery
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $subaccountId,
        public readonly string $body,
        public readonly array $headers,
        public readonly string $reason,
    ) {
    }
}

// cookbook:end job-types
// cookbook:start stores
/** What the receiver needs from your app. Replace each with your database, cache or queue. */
interface ReceiverStores
{
    /** The secret of the webhook you registered for this subaccount (recipe 2 saves it), or null. */
    public function secretFor(string $subaccountId): ?string;

    /** Whether this delivery id was recorded before (by remember). */
    public function seen(string $deliveryId): bool;

    /**
     * Records a delivery id, after its event is on your queue. Keep ids for 2 days: Astrada stops
     * retrying a delivery a little over a day after the first attempt.
     */
    public function remember(string $deliveryId): void;

    /** Puts a verified event on your queue. */
    public function enqueue(WebhookJob $job): void;

    /** Keeps a signed delivery the SDK could not read. */
    public function keep(KeptDelivery $kept): void;
}
// cookbook:end stores

/** The path each webhook is registered at: one per subaccount, so the path picks the secret. */
const DELIVERY_PREFIX = '/astrada/webhooks/';

/**
 * The largest body read. Anyone can call this URL, and the body is held in memory until its
 * signature is checked, so refuse a bigger one (413) instead of holding whatever is sent.
 */
const MAX_BODY_BYTES = 1024 * 1024;

// cookbook:start receive
/**
 * Checks one delivery and returns the status to answer with. Throws when the delivery should be
 * sent again (your store or queue failed): answer 500 then.
 *
 * @param array<string, string|array<string>> $headers the request headers (PSR-7 getHeaders() works as it is)
 */
function receiveDelivery(ReceiverStores $stores, string $subaccountId, string $body, array $headers): int
{
    $secret = $stores->secretFor($subaccountId);
    if ($secret === null) {
        // Not a webhook you registered (or its secret is missing from your store). Any answer
        // outside 2xx makes Astrada send a real delivery again later, after you fix the store.
        return 404;
    }

    $plainHeaders = [];
    foreach ($headers as $name => $value) {
        $plainHeaders[strtolower($name)] = is_array($value) ? implode(', ', $value) : $value;
    }
    try {
        // The signature is checked on the raw bytes, before anything parses them.
        $event = Webhooks::verify($body, $plainHeaders, $secret);
    } catch (WebhookEventTypeMismatchException $mismatch) {
        // Signed by Astrada, but its body does not fit its type. A retry would send the same
        // bytes, so keep it and answer 2xx. After the 2xx Astrada will not send it again: if
        // keeping it fails, this throws and the delivery gets a 500 instead.
        $stores->keep(new KeptDelivery($subaccountId, $body, $plainHeaders, $mismatch->getMessage()));
        return 204;
    } catch (WebhookNotJsonException $notJson) {
        // Signed by Astrada, but the body is not JSON. Also a WebhookVerificationException, so it
        // is caught first. A retry would send the same bytes: keep it and answer 2xx, as above.
        $stores->keep(new KeptDelivery($subaccountId, $body, $plainHeaders, $notJson->getMessage()));
        return 204;
    } catch (WebhookVerificationException) {
        // Cannot be trusted: a bad or missing signature, or a timestamp outside five minutes.
        return 400;
    }
    if ($event->unreadable) {
        // Signed by Astrada, but this SDK cannot read the body (often an SDK older than the
        // event). Keep it, as above, and answer 2xx.
        $where = $event->unreadableField !== '' ? ' at ' . $event->unreadableField : '';
        $reason = 'unreadable' . $where . ': ' . $event->unreadableProblem;
        $stores->keep(new KeptDelivery($subaccountId, $body, $plainHeaders, $reason));
        return 204;
    }

    // A delivery that is retried keeps its id. Skip one you have already queued.
    if ($stores->seen($event->id)) {
        return 204;
    }
    // Queue first, then record the id. A crash between the two queues the retry again: an
    // occasional duplicate job, which the worker handles (each write is safe to repeat). The other
    // order would lose the event: the retry would find the id recorded and be skipped. To have no
    // duplicates at all, record the id and the job in one database transaction (an outbox).
    // If either step throws, the delivery gets a 500 and Astrada sends it again.
    $stores->enqueue(new WebhookJob($subaccountId, $event));
    $stores->remember($event->id);
    // Answer now. The work happens in the worker, after this answer.
    return 204;
}
// cookbook:end receive

/**
 * The request handler for your HTTP route: takes the PSR-7 request (your framework's, or
 * ServerRequest::fromGlobals()) and returns the status to answer with, with an empty body. Every
 * delivery gets an answer.
 */
function webhookEndpoint(ReceiverStores $stores, ServerRequestInterface $request): int
{
    $path = $request->getUri()->getPath();
    $segment = substr($path, strlen(DELIVERY_PREFIX));
    if ($request->getMethod() !== 'POST' || !str_starts_with($path, DELIVERY_PREFIX) || str_contains($segment, '/')) {
        return 404;
    }
    // Recipe 2 puts the subaccount id in the path with rawurlencode; this reads it back.
    $subaccountId = rawurldecode($segment);
    $length = $request->getHeaderLine('Content-Length');
    if ($length !== '' && !ctype_digit($length)) {
        // Not a byte count (negative, or not a number).
        return 400;
    }
    if ($length !== '' && (int) $length > MAX_BODY_BYTES) {
        // Answer at once, without reading the body at all.
        return 413;
    }
    try {
        // Read at most one byte over the cap, also when no Content-Length was sent.
        $stream = $request->getBody();
        $body = '';
        while (!$stream->eof() && strlen($body) <= MAX_BODY_BYTES) {
            $chunk = $stream->read(MAX_BODY_BYTES + 1 - strlen($body));
            if ($chunk === '') {
                break;
            }
            $body .= $chunk;
        }
        if (strlen($body) > MAX_BODY_BYTES) {
            return 413;
        }
        return receiveDelivery($stores, $subaccountId, $body, $request->getHeaders());
    } catch (\Throwable $error) {
        // Your store or queue failed, or the client went away mid-body: 500, so Astrada sends it
        // again.
        error_log('webhook delivery not taken: ' . get_class($error));
        return 500;
    }
}

// cookbook:start transaction-table
/** The newest copy of each transaction your app has seen, by transaction id. */
final class TransactionTable
{
    /** @var array<string, array{status: ?string, amount: ?float, currency: ?string, updatedAt: \DateTimeInterface}> */
    public array $rows = [];
}

// cookbook:end transaction-table
// cookbook:start worker
/**
 * The worker: does the work for one event, after the delivery was answered. Events can arrive in
 * any order, and an event can be queued again after a crash, so each write here is safe to repeat.
 */
function work(WebhookJob $job, TransactionTable $transactions): void
{
    $event = $job->event;
    $transaction = $event->data;
    if (in_array($event->type, ['transaction.created', 'transaction.updated'], true) && $transaction instanceof Transaction) {
        $id = (string) $transaction->getId();
        $known = $transactions->rows[$id] ?? null;
        // Keep the newest copy: an older update that arrives late must not overwrite a newer one.
        $updatedAt = $transaction->getUpdatedAt() ?? new \DateTimeImmutable('@0');
        if ($known !== null && $known['updatedAt'] >= $updatedAt) {
            return;
        }
        $transactions->rows[$id] = [
            'status' => $transaction->getStatus(),
            'amount' => $transaction->getTransactionHoldAmount(),
            'currency' => $transaction->getTransactionCurrency(),
            'updatedAt' => $updatedAt,
        ];
        return;
    }
    if ($event->type === 'cardsubscription.created') {
        error_log('card enrolled on subaccount ' . $job->subaccountId . ': ' . json_encode($event->raw));
        return;
    }
    // Every other type, including types newer than this SDK: log it, or route it to its own worker.
    error_log('event ' . $event->type . ' ' . $event->id);
}
// cookbook:end worker

/**
 * File-backed stores for the demo: PHP's built-in server runs each request with fresh memory, so
 * the seen ids and the transaction table are kept in files next to the secrets. In production,
 * each is your database or queue.
 */
final class DemoStores implements ReceiverStores
{
    private const SEEN_FILE = '.astrada-demo-seen.json';
    private const TABLE_FILE = '.astrada-demo-transactions.ser';

    /** @var list<WebhookJob> */
    private array $queued = [];

    public function secretFor(string $subaccountId): ?string
    {
        // Reads the file on every delivery to keep the demo short. Your app keeps the secrets in
        // its database or a cache, not a file read per request.
        $text = @file_get_contents('.astrada-webhooks.json');
        $saved = $text === false ? null : json_decode($text, true);
        $secret = is_array($saved) ? ($saved[$subaccountId]['secret'] ?? null) : null;
        return is_string($secret) ? $secret : null;
    }

    public function seen(string $deliveryId): bool
    {
        return isset($this->seenIds()[$deliveryId]);
    }

    public function remember(string $deliveryId): void
    {
        $this->locked(function () use ($deliveryId): void {
            $ids = $this->seenIds();
            $ids[$deliveryId] = time();
            file_put_contents(self::SEEN_FILE, json_encode($ids));
        });
    }

    public function enqueue(WebhookJob $job): void
    {
        // A real queue runs the worker in another process. Here it runs after the answer.
        $this->queued[] = $job;
    }

    public function keep(KeptDelivery $kept): void
    {
        error_log('kept a delivery the SDK could not read: ' . $kept->reason);
    }

    /**
     * Runs the queued jobs. Duplicate jobs are expected (recipe 1 queues before it records), and
     * two requests could read and write the table at once: the read-then-write runs under a lock.
     */
    public function runQueued(): void
    {
        foreach ($this->queued as $job) {
            $this->locked(function () use ($job): void {
                $text = @file_get_contents(self::TABLE_FILE);
                $table = $text === false ? false : unserialize($text, ['allowed_classes' => [TransactionTable::class, \DateTime::class, \DateTimeImmutable::class]]);
                $table = $table instanceof TransactionTable ? $table : new TransactionTable();
                work($job, $table);
                file_put_contents(self::TABLE_FILE, serialize($table));
            });
        }
        $this->queued = [];
    }

    /** @return array<string, int> */
    private function seenIds(): array
    {
        $text = @file_get_contents(self::SEEN_FILE);
        $ids = $text === false ? null : json_decode($text, true);
        return is_array($ids) ? $ids : [];
    }

    private function locked(callable $step): void
    {
        $lock = fopen('.astrada-demo.lock', 'c');
        if ($lock === false) {
            throw new \RuntimeException('cannot open the demo lock file');
        }
        try {
            flock($lock, LOCK_EX);
            $step();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

function main(): void
{
    if (PHP_SAPI === 'cli-server') {
        // One request, from PHP's built-in server.
        $stores = new DemoStores();
        http_response_code(webhookEndpoint($stores, ServerRequest::fromGlobals()));
        header('Content-Length: 0');
        if (function_exists('fastcgi_finish_request')) {
            // Under PHP-FPM this sends the answer now; the built-in server sends it when the jobs
            // below are done.
            fastcgi_finish_request();
        }
        $stores->runQueued();
        return;
    }
    $port = (int) (getenv('PORT') ?: '3000');
    echo 'Listening on http://localhost:' . $port . DELIVERY_PREFIX . "<subaccountId>\n";
    passthru(escapeshellarg(PHP_BINARY) . ' -S ' . escapeshellarg('0.0.0.0:' . $port) . ' ' . escapeshellarg(__FILE__));
}

// Run directly (php examples/01-receive-webhooks.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
