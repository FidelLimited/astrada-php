<?php

declare(strict_types=1);

namespace Astrada;

use Astrada\Internal\DateTimeText;
use Astrada\Internal\SentDateTime;

/**
 * A transaction message's `dateTime` as the API sent it, and whether it had a UTC offset.
 *
 * Visa and Amex send UTC (`...Z`): an exact moment, so hasOffset() is true and
 * toDateTimeImmutable() returns it. Mastercard sends the merchant's local date and time with no
 * offset: the wall-clock time where the card was used. Astrada does not receive that merchant's
 * time zone, so it is not an exact moment: hasOffset() is false and toDateTimeImmutable() is null.
 * Show localDateTime() as it is, or use atOffset() when you know the merchant's zone. The API
 * definition marks such fields `x-offset-optional`.
 *
 * The model getter still returns a \DateTime, which reads a value with no offset in PHP's default
 * time zone; TransactionDateTime::of($message->getDateTime()) gives this view of it:
 *
 *     $when = TransactionDateTime::of($message->getDateTime());
 *     echo match (true) {
 *         $when === null => '',
 *         !$when->isParsed() => $when->raw,
 *         $when->hasOffset() => $when->toDateTimeImmutable()?->format(DATE_ATOM) ?? $when->raw,
 *         default => $when->localDateTime()->format('Y-m-d H:i:s') . ' (merchant local time)',
 *     };
 *
 * A value in a form this SDK cannot read is kept as $raw with isParsed() false (fromApi() only;
 * parse() throws). Read without regular expressions: Internal\DateTimeText splits the text by
 * position and DateTimeImmutable::createFromFormat() reads the parts.
 */
final class TransactionDateTime implements \JsonSerializable, \Stringable
{
    /** The largest UTC offset, in minutes, as Java's ZoneOffset allows (+18:00 and -18:00). */
    private const MAX_OFFSET_MINUTES = 18 * 60;

    /**
     * @param string $raw the value as the API sent it
     * @param \DateTimeImmutable|null $local the date and time as written, carried in UTC; null when unreadable
     * @param \DateTimeZone|null $offset the offset the API sent; null when it sent none
     */
    private function __construct(
        public readonly string $raw,
        private readonly ?\DateTimeImmutable $local,
        private readonly ?\DateTimeZone $offset,
    ) {
    }

    /**
     * Reads `YYYY-MM-DDTHH:MM`, then optionally `:SS` and, after seconds only, a fraction, then
     * optionally `Z`, `+hh:mm`, `+hhmm`, `-hh:mm` or `-hhmm` (the `T` and `Z` in either case, and
     * a space for the `T`, as this SDK's webhook reader and Python's fromisoformat() accept).
     * A fraction is kept to the microsecond.
     *
     * @throws \InvalidArgumentException for any other form, or an impossible date, time or offset
     */
    public static function parse(string $raw): self
    {
        $fail = static fn (): \InvalidArgumentException =>
            new \InvalidArgumentException('Not an ISO 8601 date-time: ' . json_encode($raw));
        $parts = DateTimeText::split($raw);
        if ($parts === null || !in_array($parts['separator'], ['T', 't', ' '], true)
            || ($parts['fraction'] !== null && $parts['seconds'] === null)) {
            throw $fail();
        }
        $written = $parts['date'] . 'T' . $parts['clock'] . ':' . ($parts['seconds'] ?? '00');
        $micro = substr(str_pad($parts['fraction'] ?? '', 6, '0'), 0, 6);
        $utc = new \DateTimeZone('UTC');
        $local = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u', $written . '.' . $micro, $utc);
        // createFromFormat rolls 2026-02-30 over to March and 25:00 to the next day: writing the
        // value back shows it.
        if ($local === false || $local->format('Y-m-d\TH:i:s') !== $written) {
            throw $fail();
        }
        $offset = null;
        if ($parts['offset'] !== null) {
            $offset = self::zone($parts['offset']);
            if ($offset === null) {
                throw $fail();
            }
        }
        return new self($raw, $local, $offset);
    }

    /**
     * The JSON value as the API sent it: null and "" (no value) give null, a string this SDK
     * cannot read is kept as $raw with isParsed() false, so one value never fails a response.
     */
    public static function fromApi(mixed $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            return new self(is_scalar($value) ? (string) $value : get_debug_type($value), null, null);
        }
        try {
            return self::parse($value);
        } catch (\InvalidArgumentException) {
            return new self($value, null, null);
        }
    }

    /**
     * The date-time a model getter returned, as the API sent it. Null gives null. It reads the
     * value as received: pass it before changing it.
     *
     * @throws \InvalidArgumentException for a \DateTimeInterface this SDK did not read from the API
     *     (one your code made), or one changed after it was read (modify(), setTimezone() and the
     *     like), since neither says any more what the API sent
     */
    public static function of(?\DateTimeInterface $value): ?self
    {
        if ($value === null) {
            return null;
        }
        if (!$value instanceof SentDateTime) {
            throw new \InvalidArgumentException('TransactionDateTime::of() takes a date-time this SDK read '
                . 'from the API (a model getter); use TransactionDateTime::parse() for text');
        }
        if (!$value->unchanged()) {
            throw new \InvalidArgumentException('TransactionDateTime::of() takes a date-time as the SDK read it; '
                . 'this one was changed after it was read');
        }
        // fromApi() gives null only for ''. ObjectSerializer never builds a SentDateTime from ''
        // (its !empty($data) guard), so the SDK does not reach this fallback today; it keeps the
        // return type non-null if that ever changes.
        return self::fromApi($value->sentText()) ?? new self($value->sentText(), null, null);
    }

    /** False when the API sent a form this SDK cannot read; only $raw holds it then. */
    public function isParsed(): bool
    {
        return $this->local !== null;
    }

    /** True when the API sent an offset (Visa, Amex): the value is an exact moment. */
    public function hasOffset(): bool
    {
        return $this->offset !== null;
    }

    /** The offset the API sent (UTC for `Z`), or null when it sent none (Mastercard). */
    public function offset(): ?\DateTimeZone
    {
        return $this->offset;
    }

    /**
     * The date and time as written: UTC for Visa and Amex, the merchant's local time for
     * Mastercard. The object's time zone is UTC only to carry the clock reading; format it, do not
     * treat it as a moment when hasOffset() is false.
     *
     * @throws \LogicException when isParsed() is false
     */
    public function localDateTime(): \DateTimeImmutable
    {
        if ($this->local === null) {
            throw new \LogicException('Not an ISO 8601 date-time this SDK can read: ' . json_encode($this->raw));
        }
        return $this->local;
    }

    /** The exact moment with the offset the API sent, or null when it sent none. */
    public function toDateTimeImmutable(): ?\DateTimeImmutable
    {
        return $this->offset === null || $this->local === null ? null : $this->atOffset($this->offset);
    }

    /**
     * This wall-clock time in the given zone or offset, for a value without one when you know the
     * merchant's (`new \DateTimeZone('-05:00')` or `new \DateTimeZone('America/Chicago')`).
     *
     * @throws \LogicException when isParsed() is false
     */
    public function atOffset(\DateTimeZone $zone): \DateTimeImmutable
    {
        $at = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u', $this->localDateTime()->format('Y-m-d\TH:i:s.u'), $zone);
        if ($at === false) {
            throw new \LogicException('Cannot place ' . json_encode($this->raw) . ' in ' . $zone->getName());
        }
        return $at;
    }

    /** The raw string. */
    public function __toString(): string
    {
        return $this->raw;
    }

    /** The raw string, so json_encode() writes back what the API sent. */
    public function jsonSerialize(): string
    {
        return $this->raw;
    }

    /** `Z`, `z`, `+hh:mm`, `+hhmm`, `-hh:mm` or `-hhmm` (DateTimeText checked the shape) as a zone; null past 18 hours. */
    private static function zone(string $offset): ?\DateTimeZone
    {
        if ($offset === 'Z' || $offset === 'z') {
            return new \DateTimeZone('UTC');
        }
        $digits = str_replace(':', '', substr($offset, 1));
        $hours = (int) substr($digits, 0, 2);
        $minutes = (int) substr($digits, 2, 2);
        if ($minutes > 59 || $hours * 60 + $minutes > self::MAX_OFFSET_MINUTES) {
            return null;
        }
        return new \DateTimeZone($offset[0] . substr($digits, 0, 2) . ':' . substr($digits, 2, 2));
    }
}
