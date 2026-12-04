<?php

declare(strict_types=1);

namespace Astrada\Webhook;

/**
 * One of the transaction messages a transaction webhook carries in `_embedded.messages`.
 *
 * This is a short form of a transaction message (`_links`, `id`, `messageType`, `network`,
 * `result`, `dateTime`, `approvalCode`, `transactionReference`), so every field may be missing.
 * Any other key the webhook sends is kept in $extra under its JSON name. $dateTime has no offset
 * for a Mastercard message (the merchant's local time, read in UTC), is in UTC for Visa and Amex,
 * and is in a zone the definition does not state for others; read the full message with
 * $client->transactionMessages->get() for the other fields.
 */
final class TransactionWebhookMessage
{
    /**
     * @param array<string, mixed>|null $links
     * @param array<string, mixed> $extra
     */
    public function __construct(
        public readonly ?array $links,
        public readonly ?string $id,
        public readonly ?string $messageType,
        public readonly ?string $network,
        public readonly ?string $result,
        public readonly ?\DateTimeImmutable $dateTime,
        public readonly ?string $approvalCode,
        public readonly ?string $transactionReference,
        public readonly array $extra = [],
    ) {
    }

    /**
     * The message read from its JSON fields.
     *
     * @throws \InvalidArgumentException a field of the wrong type, an id that is not a UUID or a
     *     dateTime that is not a date and time
     */
    public static function fromArray(mixed $value): self
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new \InvalidArgumentException('a message is not a JSON object');
        }
        $links = $value['_links'] ?? null;
        if ($links !== null && (!is_array($links) || ($links !== [] && array_is_list($links)))) {
            throw new \InvalidArgumentException('_links is not an object');
        }
        $id = self::text($value, 'id');
        if ($id !== null && !preg_match('/^(urn:)?(uuid:)?\{*[0-9a-fA-F]{8}-?[0-9a-fA-F]{4}-?[0-9a-fA-F]{4}-?[0-9a-fA-F]{4}-?[0-9a-fA-F]{12}\}*\z/', $id)) {
            throw new \InvalidArgumentException('id is not a UUID');
        }
        $dateTime = $value['dateTime'] ?? null;
        $parsed = null;
        // "" (the Mastercard clearing mapper can send it when it has no date) reads as null.
        if ($dateTime !== null && $dateTime !== '') {
            if (!is_string($dateTime)
                || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?\z/i', $dateTime)) {
                throw new \InvalidArgumentException('dateTime is not a date and time');
            }
            try {
                $parsed = new \DateTimeImmutable($dateTime, new \DateTimeZone('UTC'));
            } catch (\Exception) {
                throw new \InvalidArgumentException('dateTime is not a date and time');
            }
        }
        $known = ['_links', 'id', 'messageType', 'network', 'result', 'dateTime', 'approvalCode', 'transactionReference'];
        return new self(
            $links,
            $id,
            self::text($value, 'messageType'),
            self::text($value, 'network'),
            self::text($value, 'result'),
            $parsed,
            self::text($value, 'approvalCode'),
            self::text($value, 'transactionReference'),
            array_diff_key($value, array_flip($known)),
        );
    }

    /** @param array<array-key, mixed> $value */
    private static function text(array $value, string $key): ?string
    {
        $field = $value[$key] ?? null;
        if ($field !== null && !is_string($field)) {
            throw new \InvalidArgumentException($key . ' is not a string');
        }
        return $field;
    }
}
