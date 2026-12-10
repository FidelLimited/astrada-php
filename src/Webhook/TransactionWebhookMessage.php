<?php

declare(strict_types=1);

namespace Astrada\Webhook;

use Astrada\Internal\DateTimeText;
use Astrada\TransactionDateTime;

/**
 * One of the transaction messages a transaction webhook carries in `_embedded.messages`.
 *
 * This is a short form of a transaction message (`_links`, `id`, `messageType`, `network`,
 * `result`, `dateTime`, `approvalCode`, `transactionReference`), so every field may be missing.
 * Any other key the webhook sends is kept in $extra under its JSON name. $dateTime has no offset
 * for a Mastercard message (the merchant's local time, read in UTC), is in UTC for Visa and Amex,
 * and is in a zone the definition does not state for others. $dateTimeAsSent keeps the text the
 * webhook sent and says whether it had an offset (TransactionDateTime::hasOffset()). Read the full
 * message with $client->transactionMessages->get() for the other fields.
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
        public readonly ?TransactionDateTime $dateTimeAsSent = null,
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
        if ($id !== null && !self::isUuid($id)) {
            throw new \InvalidArgumentException('id is not a UUID');
        }
        $dateTime = $value['dateTime'] ?? null;
        $parsed = null;
        $asSent = null;
        // "" (the Mastercard clearing mapper can send it when it has no date) reads as null.
        if ($dateTime !== null && $dateTime !== '') {
            if (!is_string($dateTime) || !self::isDateTime($dateTime)) {
                throw new \InvalidArgumentException('dateTime is not a date and time');
            }
            try {
                $parsed = new \DateTimeImmutable($dateTime, new \DateTimeZone('UTC'));
            } catch (\Exception) {
                throw new \InvalidArgumentException('dateTime is not a date and time');
            }
            $asSent = TransactionDateTime::fromApi($dateTime);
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
            $asSent,
        );
    }

    /**
     * The UUID forms Python's uuid.UUID() reads, as the Python SDK checks: 32 hex digits, with a
     * hyphen allowed (not required) after the 8th, 12th, 16th and 20th; optionally after `urn:`
     * and then `uuid:` (lower case), and between any number of `{` before and `}` after.
     */
    private static function isUuid(string $id): bool
    {
        if (str_starts_with($id, 'urn:')) {
            $id = substr($id, 4);
        }
        if (str_starts_with($id, 'uuid:')) {
            $id = substr($id, 5);
        }
        $id = rtrim(ltrim($id, '{'), '}');
        $hex = 0;
        $hyphenAfter = -1;
        $length = strlen($id);
        for ($i = 0; $i < $length; $i++) {
            if ($id[$i] === '-') {
                if (!in_array($hex, [8, 12, 16, 20], true) || $hyphenAfter === $hex) {
                    return false;
                }
                $hyphenAfter = $hex;
            } elseif (ctype_xdigit($id[$i])) {
                $hex++;
            } else {
                return false;
            }
        }
        return $hex === 32;
    }

    /**
     * `YYYY-MM-DD`, then `T`, `t` or a space, then `HH:MM`, optional `:SS` with an optional
     * fraction, and an optional `Z`, `z`, `+hh:mm` or `+hhmm` (or `-`).
     */
    private static function isDateTime(string $text): bool
    {
        $parts = DateTimeText::split($text);
        return $parts !== null
            && in_array($parts['separator'], ['T', 't', ' '], true)
            && ($parts['fraction'] === null || $parts['seconds'] !== null);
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
