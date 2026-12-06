<?php

declare(strict_types=1);

namespace Astrada\Webhook;

use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\WebhookEventTypeMismatchException;
use Astrada\Exceptions\WebhookNotJsonException;
use Astrada\Exceptions\WebhookVerificationException;
use Astrada\Http\RouteTemplate;
use Astrada\Internal\DateTimeText;
use Astrada\Internal\Numbers;
use Astrada\Model;
use Astrada\Model\ModelInterface;
use Astrada\ObjectSerializer;
use Psr\Http\Message\RequestInterface;

/**
 * Checks that a webhook came from Astrada: a port of the Python SDK's astrada/webhooks.py, with the
 * same headers, signing scheme and tolerance.
 *
 * Astrada delivers webhooks through Svix. Each delivery carries webhook-id, webhook-timestamp and
 * webhook-signature headers (Svix also sends the same values as svix-id, svix-timestamp and
 * svix-signature). The signature is `v1,` + base64(HMAC-SHA256(key, "{id}.{timestamp}.{body}")),
 * where the key is the base64-decoded webhook secret (after its `whsec_` prefix) returned once
 * when the webhook is created.
 */
final class Webhooks
{
    /** The largest accepted difference between the delivery time and now, in seconds. */
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    /**
     * The event types whose WebhookEvent::$data is the model of an API resource. $data for the other
     * event types (bank linking, bank transactions, matches, network bulk feeds, merchant enrichment)
     * is the parsed JSON (arrays); WebhookEvent::payload() reads every event type as its model in
     * PAYLOAD_MODELS.
     */
    public const EVENT_MODELS = [
        'transactionmessage.created' => Model\TransactionMessage::class,
        'transaction.created' => Model\Transaction::class,
        'transaction.updated' => Model\Transaction::class,
        'cardsubscription.created' => Model\CardSubscription::class,
        'cardsubscription.updated' => Model\CardSubscription::class,
        'cardholder.updated' => Model\Cardholder::class,
    ];

    /**
     * The model of each event type's body, as api-spec's webhook payload schemas describe it:
     * what WebhookEvent::payload() returns.
     */
    public const PAYLOAD_MODELS = [
        'transactionmessage.created' => Model\TransactionMessageWebhookPayload::class,
        'transaction.created' => Model\TransactionWebhookPayload::class,
        'transaction.updated' => Model\TransactionWebhookPayload::class,
        'cardsubscription.created' => Model\CardSubscriptionWebhookPayload::class,
        'cardsubscription.updated' => Model\CardSubscriptionWebhookPayload::class,
        'cardholder.updated' => Model\CardholderWebhookPayload::class,
        'banklink.completed' => Model\BankLinkCompletedWebhookPayload::class,
        'bankaccount.state_changed' => Model\BankAccountStateChangedWebhookPayload::class,
        'banktransaction.created' => Model\BankTransactionCreatedWebhookPayload::class,
        'banktransaction.deleted' => Model\BankTransactionDeletedWebhookPayload::class,
        'transaction.match.created' => Model\TransactionMatchCreatedWebhookPayload::class,
        'transaction.match.deleted' => Model\TransactionMatchDeletedWebhookPayload::class,
        'networkbulkfeed.statechanged' => Model\NetworkBulkFeedWebhookPayload::class,
        'enrichment.merchant.created' => Model\MerchantEnrichmentWebhookPayload::class,
    ];

    /**
     * Check the signature and age of a webhook delivery and return it as a WebhookEvent.
     *
     * @param string $payload the raw request body, exactly as received (do not decode and encode it again)
     * @param array<string, string|array<string>> $headers the request headers (names match in any case;
     *     PSR-7 getHeaders() works as it is)
     * @param string $secret the webhook's secret, as returned when the webhook was created
     * @param int $toleranceSeconds largest accepted difference between the delivery time and now
     * @param float|int|null $now the current Unix time; for tests
     * @throws WebhookNotJsonException signed, but the body is not JSON (catch it first): keep it and answer 2xx
     * @throws WebhookEventTypeMismatchException the body is not the kind its event type names: keep a copy,
     *     then answer 2xx
     * @throws WebhookVerificationException the delivery must be rejected (answer 400)
     */
    public static function verify(
        string $payload,
        array $headers,
        #[\SensitiveParameter] string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        float|int|null $now = null,
    ): WebhookEvent {
        $msgId = self::firstOf($headers, 'webhook-id', 'svix-id');
        $timestamp = self::firstOf($headers, 'webhook-timestamp', 'svix-timestamp');
        $signatures = self::firstOf($headers, 'webhook-signature', 'svix-signature');
        if ($msgId === null || $timestamp === null || $signatures === null) {
            throw new WebhookVerificationException('Missing webhook-id, webhook-timestamp or webhook-signature header');
        }
        $sentAt = Numbers::parseInt($timestamp);
        if ($sentAt === null) {
            throw new WebhookVerificationException('Invalid webhook-timestamp header');
        }
        $current = (int) ($now ?? time());
        // A range check, the same as the other SDKs.
        if (!($current - $toleranceSeconds <= $sentAt && $sentAt <= $current + $toleranceSeconds)) {
            throw new WebhookVerificationException('The webhook timestamp is outside the accepted window');
        }

        $expected = hash_hmac('sha256', $msgId . '.' . $timestamp . '.' . $payload, self::secretKey($secret), true);
        // The header can hold several space-separated "v1,<signature>" entries (during secret rotation).
        foreach (explode(' ', $signatures) as $entry) {
            $comma = strpos($entry, ',');
            $version = $comma === false ? $entry : substr($entry, 0, $comma);
            $signature = $comma === false ? '' : substr($entry, $comma + 1);
            if ($version !== 'v1' || $signature === '') {
                continue;
            }
            $received = Base64::lenient($signature);
            if ($received === null || !hash_equals($expected, $received)) {
                continue;
            }
            $eventTypeHeader = self::header($headers, 'webhook-event-type');
            [$ok, $raw, $isObject] = self::decode($payload);
            if (!$ok) {
                // Signed by Astrada, so not a forgery, and a retry would send the same bytes: keep
                // it and answer 2xx.
                $event = new WebhookEvent($msgId, $eventTypeHeader, $sentAt, $payload, $payload, 'the body is not JSON');
                $event->unreadable = true;
                $event->unreadableProblem = 'the body is not JSON';
                throw new WebhookNotJsonException($event);
            }
            $eventType = self::signedEventType($eventTypeHeader, $raw, $isObject, true);
            [$data, $problem] = self::eventData($eventType, $raw, $isObject);
            return new WebhookEvent($msgId, $eventType, $sentAt, $data, $raw, $problem, $isObject);
        }
        throw new WebhookVerificationException('No matching webhook signature');
    }

    /**
     * verify() for a PSR-7 request (a CakePHP, Laravel or Slim request): its body and headers.
     *
     * @param float|int|null $now the current Unix time; for tests
     */
    public static function verifyRequest(
        RequestInterface $request,
        #[\SensitiveParameter] string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        float|int|null $now = null,
    ): WebhookEvent {
        $body = $request->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        $payload = $body->getContents();
        if ($body->isSeekable()) {
            $body->rewind();
        }
        return self::verify($payload, $request->getHeaders(), $secret, $toleranceSeconds, $now);
    }

    /**
     * Whether $body has the shape of $eventType's body. An event type this SDK does not know, a
     * missing type and a body that is not a JSON object fit.
     */
    public static function eventTypeFits(?string $eventType, mixed $body, ?bool $isObject = null): bool
    {
        $isObject ??= is_array($body) && ($body === [] || !array_is_list($body));
        if (!$isObject || !is_array($body)) {
            return true;
        }
        $has = static function (string ...$keys) use ($body): bool {
            foreach ($keys as $key) {
                if (!array_key_exists($key, $body)) {
                    return false;
                }
            }
            return true;
        };
        $href = self::selfHref($body);
        // Each rule asks only for what the producer always sets, the same rules as the other SDKs.
        // A key whose value is null counts as present, except the id and messageType of a
        // transactionmessage.created body.
        return match ($eventType ?? '') {
            // Real deliveries carry no _links; a self link elsewhere is refused.
            'transactionmessage.created' => $href !== null
                ? str_starts_with($href, '/transaction-messages/')
                : ($body['id'] ?? null) !== null && ($body['messageType'] ?? null) !== null && array_key_exists('cardId', $body),
            'transaction.created', 'transaction.updated' => str_starts_with($href ?? '', '/transactions/'),
            'cardsubscription.created', 'cardsubscription.updated' => str_starts_with($href ?? '', '/card-subscriptions/'),
            'cardholder.updated' => RouteTemplate::matches('/cards/{cardId}/cardholder', $href ?? ''),
            'banklink.completed' => $has('bankLinkId', 'bankAccounts'),
            'bankaccount.state_changed' => $has('bankAccountId', 'state', 'previousState'),
            // A deleted body has a deletedAt, which a created one never has.
            'banktransaction.created' => $has('id', 'amount') && ($body['deletedAt'] ?? null) === null,
            'banktransaction.deleted' => $has('id', 'deletedAt'),
            // Only a non-null top-level reason refuses a created body.
            'transaction.match.created' => $has('matchId', 'matches') && ($body['reason'] ?? null) === null,
            'transaction.match.deleted' => $has('matchId', 'bankTransactionId', 'reason'),
            'networkbulkfeed.statechanged' => str_starts_with($href ?? '', '/network-bulk-feeds/') && $has('newState'),
            'enrichment.merchant.created' => $has('merchant'),
            default => true,
        };
    }

    /**
     * A delivery your server verified earlier and stored, read again: for replaying an event this
     * SDK could not read when it arrived (WebhookEvent::$unreadable), after you update the SDK.
     *
     * It checks no signature (and the age limit of verify() would refuse a stored delivery anyway),
     * so pass only what you stored after a successful check, never a body from a request.
     *
     * @param string|array<array-key, mixed> $body the raw body as received, or the parsed JSON (arrays)
     * @param string|null $eventType the delivery's webhook-event-type ($event->type); null when it had none
     * @param string $id the delivery's webhook-id ($event->id)
     * @param int|float|string|\DateTimeInterface $timestamp the delivery's webhook-timestamp: Unix
     *     seconds (a number or an all-digit string), a DateTimeInterface, or an ISO 8601 string with Z
     *     or an offset
     * @throws WebhookEventTypeMismatchException $eventType and the body's eventType differ
     * @throws ApiValueException a blank $eventType or an empty $id, an invalid timestamp, or a body that is not JSON
     */
    public static function parseStored(string|array $body, ?string $eventType, string $id, int|float|string|\DateTimeInterface $timestamp): WebhookEvent
    {
        if ($eventType !== null && trim($eventType) === '') {
            throw new ApiValueException('parseStored needs the stored webhook-event-type, or null when the delivery had none (eventType is blank)');
        }
        if (trim($id) === '') {
            throw new ApiValueException('parseStored needs the stored webhook-id (id is empty)');
        }
        $seconds = self::storedSeconds($timestamp);
        if (is_array($body)) {
            $raw = $body;
            $isObject = $body === [] || !array_is_list($body);
        } else {
            [$ok, $raw, $isObject] = self::decode($body);
            if (!$ok) {
                throw new ApiValueException(sprintf('The stored %s delivery %s is not JSON', (string) $eventType, $id));
            }
        }
        // Checked for its shape when it arrived (verify()); here only a body's own eventType.
        $eventType = self::signedEventType($eventType, $raw, $isObject, false);
        [$data, $problem] = self::eventData($eventType, $raw, $isObject);
        return new WebhookEvent($id, $eventType, $seconds, $data, $raw, $problem, $isObject);
    }

    /**
     * The headers Astrada (Svix) would send with $body, signed with $secret: for testing your own
     * webhook endpoint without a real delivery. Send $body exactly as signed (an array is encoded
     * with json_encode($body) first; send that string). Never use it to sign anything that leaves
     * your tests.
     *
     * @param string|array<array-key, mixed> $body
     * @return array<string, string> webhook-id, webhook-timestamp, webhook-signature, Content-Type
     *     and, when given, webhook-event-type
     */
    public static function signTestWebhook(
        #[\SensitiveParameter] string $secret,
        string|array $body,
        ?string $eventType = null,
        ?string $msgId = null,
        ?int $timestamp = null,
    ): array {
        $raw = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;
        $msgId = $msgId !== null && $msgId !== '' ? $msgId : 'msg_' . bin2hex(random_bytes(16));
        $sentAt = (string) ($timestamp ?? time());
        $signature = base64_encode(hash_hmac('sha256', $msgId . '.' . $sentAt . '.' . $raw, self::secretKey($secret), true));
        $headers = [
            'webhook-id' => $msgId,
            'webhook-timestamp' => $sentAt,
            'webhook-signature' => 'v1,' . $signature,
            'Content-Type' => 'application/json',
        ];
        if ($eventType !== null && $eventType !== '') {
            $headers['webhook-event-type'] = $eventType;
        }
        return $headers;
    }

    /**
     * The event type to dispatch on. A body with a top-level `eventType` names its own type under
     * the signature: that is used, and a webhook-event-type header that says otherwise is refused.
     * A body without it is checked against the shape of the type the header names.
     */
    private static function signedEventType(?string $header, mixed $body, bool $isObject, bool $shapeCheck): ?string
    {
        $signed = $isObject && is_array($body) ? ($body['eventType'] ?? null) : null;
        if (is_string($signed) && $signed !== '') {
            if ($header !== null && $header !== $signed) {
                throw new WebhookEventTypeMismatchException($header, $signed);
            }
            return $signed;
        }
        if ($shapeCheck && !self::eventTypeFits($header, $body, $isObject)) {
            throw new WebhookEventTypeMismatchException((string) $header);
        }
        return $header;
    }

    /** @return array{0: mixed, 1: string} the data (a model, or the parsed JSON) and what did not fit */
    private static function eventData(?string $eventType, mixed $raw, bool $isObject): array
    {
        $model = self::EVENT_MODELS[$eventType ?? ''] ?? null;
        if ($model === null || !$isObject || !is_array($raw)) {
            return [$raw, ''];
        }
        [$data, $problem] = self::readModel($model, $raw);
        // A body this SDK cannot read as the model still reaches the handler, as arrays.
        return $data === null ? [$raw, $problem] : [$data, ''];
    }

    /**
     * $raw (a parsed JSON object, as arrays) read as $model. Used by verify(), parseStored() and
     * WebhookEvent::payload().
     *
     * @internal
     * @template T of ModelInterface
     * @param class-string<T> $model
     * @param array<array-key, mixed> $raw
     * @return array{0: T|null, 1: string} the model (null when the body does not fit) and what did not fit
     */
    public static function readModel(string $model, array $raw): array
    {
        try {
            $json = json_decode(json_encode($raw, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
            $data = ObjectSerializer::deserialize($json, '\\' . $model);
            if ($data instanceof $model) {
                return [$data, ''];
            }
            return [null, 'the body does not fit the model'];
        } catch (\Throwable $e) {
            return [null, $e->getMessage()];
        }
    }

    /**
     * The path of the body's self link: a relative href, or the path part of an absolute one.
     *
     * @param array<array-key, mixed> $body
     */
    private static function selfHref(array $body): ?string
    {
        $links = $body['_links'] ?? null;
        $link = is_array($links) ? ($links['self'] ?? null) : null;
        $href = is_string($link) ? $link : (is_array($link) ? ($link['href'] ?? null) : null);
        if (!is_string($href)) {
            return null;
        }
        $path = parse_url($href, PHP_URL_PATH);
        return is_string($path) ? $path : '';
    }

    /** @return array{0: bool, 1: mixed, 2: bool} whether the body is JSON, the parsed body (arrays), whether it is an object */
    private static function decode(string $payload): array
    {
        // Python's json.loads reads a UTF-8 body with a byte order mark; so does this.
        if (str_starts_with($payload, "\xEF\xBB\xBF")) {
            $payload = substr($payload, 3);
        }
        try {
            $value = json_decode($payload, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [false, null, false];
        }
        return [true, self::toArrays($value), $value instanceof \stdClass];
    }

    private static function toArrays(mixed $value): mixed
    {
        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }
        if (is_array($value)) {
            return array_map([self::class, 'toArrays'], $value);
        }
        return $value;
    }

    private static function secretKey(#[\SensitiveParameter] string $secret): string
    {
        $encoded = str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret;
        $key = Base64::strict($encoded);
        if ($key === null) {
            throw new WebhookVerificationException('The webhook secret is not base64');
        }
        if ($key === '') {
            throw new WebhookVerificationException('The webhook secret is empty');
        }
        return $key;
    }

    /** @param array<string, string|array<string>> $headers */
    private static function firstOf(array $headers, string $name, string $fallback): ?string
    {
        $value = self::header($headers, $name);
        if ($value === null || $value === '') {
            $value = self::header($headers, $fallback);
        }
        return $value === null || $value === '' ? null : $value;
    }

    /** @param array<array-key, mixed> $headers */
    private static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $name) {
                if (is_array($value)) {
                    return $value === [] ? null : (string) reset($value);
                }
                return (string) $value;
            }
        }
        return null;
    }

    /** Unix seconds of a stored webhook timestamp; ApiValueException for anything else. */
    private static function storedSeconds(int|float|string|\DateTimeInterface $timestamp): int
    {
        $refuse = new ApiValueException(sprintf('parseStored needs a valid timestamp: Unix seconds (a number or an all-digit string), a '
            . 'DateTimeInterface, or an ISO 8601 string with Z or an offset; got %s', is_scalar($timestamp) ? var_export($timestamp, true) : get_debug_type($timestamp)));
        if ($timestamp instanceof \DateTimeInterface) {
            return $timestamp->getTimestamp();
        }
        if (is_string($timestamp) && $timestamp !== '' && ctype_digit($timestamp)) {
            $timestamp = Numbers::parseInt($timestamp) ?? throw $refuse;
        }
        if (is_int($timestamp) || is_float($timestamp)) {
            if (is_float($timestamp) && !is_finite($timestamp)) {
                throw $refuse;
            }
            // Unix seconds up to 10^11 (year 5138); a larger number is likely milliseconds.
            if ($timestamp < 0 || $timestamp > 100_000_000_000) {
                throw $refuse;
            }
            return (int) $timestamp;
        }
        // YYYY-MM-DDTHH:MM, optional :SS and fraction (a fraction may follow HH:MM), then Z or an offset.
        $parts = DateTimeText::split($timestamp);
        if ($parts === null || $parts['separator'] !== 'T' || $parts['offset'] === null) {
            throw $refuse;
        }
        $fraction = '.' . substr(str_pad($parts['fraction'] ?? '0', 6, '0'), 0, 6);
        $offset = strtoupper($parts['offset']) === 'Z' ? '+00:00' : $parts['offset'];
        if (!str_contains($offset, ':')) {
            $offset = substr($offset, 0, 3) . ':' . substr($offset, 3);
        }
        $clock = $parts['date'] . $parts['separator'] . $parts['clock'] . ':' . ($parts['seconds'] ?? '00');
        $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.uP', $clock . $fraction . $offset);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw $refuse;
        }
        return $date->getTimestamp();
    }
}
