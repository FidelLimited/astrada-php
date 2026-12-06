<?php

declare(strict_types=1);

namespace Astrada\Webhook;

use Astrada\Enums\EventType;
use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\WebhookNotJsonException;
use Astrada\Exceptions\WebhookPayloadException;
use Astrada\Exceptions\WebhookVerificationException;
use Psr\Http\Message\RequestInterface;

/**
 * Verify deliveries and call the handler registered for each event type:
 *
 *     $webhooks = new WebhookHandler(getenv('ASTRADA_WEBHOOK_SECRET'));
 *     $webhooks->on(EventType::TRANSACTION_CREATED, function (WebhookEvent $event): void {
 *         // $event->data is an Astrada\Model\Transaction
 *     });
 *     $event = $webhooks->handle($rawBody, $headers);
 *
 * The handler's $event->data is typed by the event type: Transaction for transaction.created and
 * transaction.updated, TransactionMessage for transactionmessage.created, CardSubscription for
 * cardsubscription.*, Cardholder for cardholder.updated, and the parsed JSON (arrays) for the others.
 * $event->payload() is the body as its event type's webhook payload model, for every event type
 * (Webhooks::PAYLOAD_MODELS), such as Astrada\Model\BankLinkCompletedWebhookPayload for
 * banklink.completed. '*' registers a handler for every event type.
 */
final class WebhookHandler
{
    /** @var array<string, list<callable(WebhookEvent): mixed>> */
    private array $handlers = [];

    public function __construct(
        #[\SensitiveParameter] private readonly string $secret,
        private readonly int $toleranceSeconds = Webhooks::DEFAULT_TOLERANCE_SECONDS,
    ) {
    }

    /**
     * Register $handler for $eventType: an EventType case or the same string
     * ('transaction.created'), or '*' for every type.
     *
     * @param callable(WebhookEvent): mixed $handler
     */
    public function on(EventType|string $eventType, callable $handler): self
    {
        $type = $eventType instanceof EventType ? $eventType->value : $eventType;
        if (trim($type) === '') {
            throw new ApiValueException('on() needs an event type, such as "transaction.created"');
        }
        $this->handlers[$type][] = $handler;
        return $this;
    }

    /**
     * Verify the delivery, then call each handler registered for its type, and each '*' handler.
     *
     * A '*' handler gets every verified JSON delivery, an unreadable one included ($event->raw is
     * the parsed body, $event->unreadable is true), so it can store deliveries for a replay. A
     * handler registered for the type gets only a delivery that fits the type's model; for one that
     * does not, WebhookPayloadException is thrown after the '*' handlers ran. A signed body that is not
     * JSON reaches no handler: WebhookNotJsonException is thrown first.
     *
     * Keep handlers short (record or queue the event, then return). Answer 2xx as soon as handling
     * returns; do slow work afterwards.
     *
     * @param string $payload the raw request body, exactly as received
     * @param array<string, string|array<string>> $headers the request headers
     * @param float|int|null $now the current Unix time; for tests
     * @return WebhookEvent the event (also when no handler is registered for its type)
     * @throws WebhookVerificationException reject the delivery (answer 400), except its subclasses
     *     WebhookEventTypeMismatchException and WebhookNotJsonException: keep a copy, then answer 2xx
     * @throws WebhookPayloadException signed, but the body does not fit its event type's model and a
     *     handler is registered for that type (store it and answer 5xx)
     */
    public function handle(string $payload, array $headers, float|int|null $now = null): WebhookEvent
    {
        $event = Webhooks::verify($payload, $headers, $this->secret, $this->toleranceSeconds, $now);
        $typed = $event->type !== '*' ? ($this->handlers[$event->type ?? ''] ?? []) : [];
        $catchAll = $this->handlers['*'] ?? [];
        if ($event->unreadable) {
            foreach ($catchAll as $handler) {
                $handler($event);
            }
            if ($typed !== []) {
                throw new WebhookPayloadException($event);
            }
            return $event;
        }
        foreach ([...$typed, ...$catchAll] as $handler) {
            $handler($event);
        }
        return $event;
    }

    /**
     * handle() for a PSR-7 request (a CakePHP, Laravel or Slim request).
     *
     * @param float|int|null $now the current Unix time; for tests
     * @throws WebhookNotJsonException
     * @throws WebhookVerificationException
     * @throws WebhookPayloadException
     */
    public function handleRequest(RequestInterface $request, float|int|null $now = null): WebhookEvent
    {
        $body = $request->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $payload = $body->getContents();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        return $this->handle($payload, $request->getHeaders(), $now);
    }
}
