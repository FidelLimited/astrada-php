<?php

declare(strict_types=1);

namespace Astrada\Webhook;

use Astrada\Model\ModelInterface;

/**
 * A verified webhook delivery.
 *
 * - $id: the delivery's webhook-id (the same on every retry of one event; use it to ignore repeats)
 * - $type: the event type, for example 'transaction.created' (the body's own signed `eventType`
 *   when it has one, else the webhook-event-type header); null if neither is there
 * - $timestamp: when the delivery was signed, Unix seconds
 * - $data: the body as a model (Astrada\Model\Transaction, TransactionMessage, CardSubscription or
 *   Cardholder) for those event types, else the parsed JSON (arrays). For a WebhookNotJsonException
 *   there is no parsed JSON: $data is the body as received
 * - $raw: the parsed JSON body (arrays), on every event you receive; for a WebhookNotJsonException the
 *   body as received. Store it as it is (Webhooks::parseStored() takes either)
 * - $messages: for transaction.created and transaction.updated, the body's `_embedded.messages` as
 *   TransactionWebhookMessage objects; an empty list otherwise. A message this SDK cannot read is
 *   left out and listed in $unreadableMessages (as sent)
 * - $unreadable: true when the event type has a model but this body does not fit it (often an SDK
 *   older than the event); $data is then the parsed JSON. The signature was correct, so store the
 *   delivery first, then answer 5xx so Astrada delivers it again; answer 2xx only once it is
 *   stored
 * - $unreadableField and $unreadableProblem: when $unreadable, what did not fit
 * - payload(): the body as the model of its event type's webhook payload schema, for every event
 *   type (Webhooks::PAYLOAD_MODELS), such as Astrada\Model\BankLinkCompletedWebhookPayload for
 *   banklink.completed; null for an event type this SDK does not know or a body that does not fit
 *   (payloadProblem() says why). $data is unchanged by it
 */
final class WebhookEvent
{
    /** @var list<TransactionWebhookMessage> */
    public readonly array $messages;
    /** @var list<mixed> */
    public readonly array $unreadableMessages;
    public bool $unreadable;
    public string $unreadableField = '';
    public string $unreadableProblem;
    private ?ModelInterface $payload = null;
    private ?string $payloadProblem = null;

    public function __construct(
        public readonly string $id,
        public readonly ?string $type,
        public readonly int $timestamp,
        public readonly mixed $data,
        public readonly mixed $raw,
        string $problem = '',
        private readonly ?bool $isObject = null,
    ) {
        [$this->messages, $this->unreadableMessages] = self::splitMessages($type, $raw);
        $model = Webhooks::EVENT_MODELS[$type ?? ''] ?? null;
        $this->unreadable = $model !== null && !$data instanceof $model;
        $this->unreadableProblem = $this->unreadable
            ? ($problem !== '' ? $problem : (is_array($raw) ? 'the body does not fit the model' : 'the body is not a JSON object'))
            : '';
    }

    /**
     * The body as the model of its event type's webhook payload (Webhooks::PAYLOAD_MODELS): for
     * example Astrada\Model\BankLinkCompletedWebhookPayload for banklink.completed and
     * Astrada\Model\TransactionWebhookPayload for transaction.created. Read on the first call and
     * kept.
     *
     * Pass the class you expect to get it typed: payload(BankLinkCompletedWebhookPayload::class)
     * returns null when the event is of another type. Null too for an event type this SDK does not
     * know, a body that is not a JSON object, and a body that does not fit the model
     * (payloadProblem() says what did not fit). A body that does not fit here does not make the event
     * $unreadable.
     *
     * @template T of ModelInterface
     * @param class-string<T>|null $as the model class you expect
     * @return ($as is null ? ModelInterface|null : T|null)
     */
    public function payload(?string $as = null): ?ModelInterface
    {
        if ($this->payloadProblem === null) {
            $this->payloadProblem = '';
            $model = Webhooks::PAYLOAD_MODELS[$this->type ?? ''] ?? null;
            if ($model === null) {
                $this->payloadProblem = 'this SDK has no payload model for the event type';
            } elseif (!is_array($this->raw) || !($this->isObject ?? ($this->raw === [] || !array_is_list($this->raw)))) {
                $this->payloadProblem = 'the body is not a JSON object';
            } else {
                [$this->payload, $this->payloadProblem] = Webhooks::readModel($model, $this->raw);
            }
        }
        if ($as !== null && !$this->payload instanceof $as) {
            return null;
        }
        return $this->payload;
    }

    /**
     * Why payload() returns null: the event type has no payload model, the body is not a JSON
     * object, or what in the body did not fit the model. Empty when payload() returns a model.
     * Empty too when payload(SomeClass::class) returns null only because the event's model is
     * another class: that is not a problem with the body.
     */
    public function payloadProblem(): string
    {
        $this->payload();
        return (string) $this->payloadProblem;
    }

    /** @return array{0: list<TransactionWebhookMessage>, 1: list<mixed>} */
    private static function splitMessages(?string $type, mixed $raw): array
    {
        if (!in_array($type, ['transaction.created', 'transaction.updated'], true) || !is_array($raw)) {
            return [[], []];
        }
        $embedded = $raw['_embedded'] ?? null;
        $messages = is_array($embedded) ? ($embedded['messages'] ?? null) : null;
        if (!is_array($messages) || !array_is_list($messages)) {
            return [[], []];
        }
        $good = [];
        $bad = [];
        foreach ($messages as $message) {
            try {
                $good[] = TransactionWebhookMessage::fromArray($message);
            } catch (\InvalidArgumentException) {
                $bad[] = $message;
            }
        }
        return [$good, $bad];
    }
}
