<?php

declare(strict_types=1);

namespace Astrada\Internal;

/**
 * A \DateTime this SDK read from the API, which also keeps the text the API sent. The generated
 * ObjectSerializer makes every date-time it reads one of these (scripts/fix_generated.py), so
 * Astrada\TransactionDateTime::of() can tell a value sent with a UTC offset from one sent without.
 * It reads the text as \DateTime always has: a value with no offset is in PHP's default time zone.
 *
 * @internal
 */
final class SentDateTime extends \DateTime
{
    private string $sentText;

    /** The moment and offset as read, to tell when the value was changed afterwards. */
    private string $asRead;

    /**
     * @param string $sentText the text the API sent
     * @param string|null $readable the same value in a form \DateTime reads, when $sentText is not
     *     (more fraction digits than PHP keeps)
     * @throws \Exception when \DateTime cannot read it
     */
    public function __construct(string $sentText, ?string $readable = null)
    {
        parent::__construct($readable ?? $sentText);
        $this->sentText = $sentText;
        $this->asRead = $this->format('U.u P');
    }

    /**
     * False after modify(), setTimezone(), setDate() or another change: the text the API sent no
     * longer describes this value.
     */
    public function unchanged(): bool
    {
        return $this->format('U.u P') === $this->asRead;
    }

    /** The text the API sent. */
    public function sentText(): string
    {
        return $this->sentText;
    }

    /**
     * serialize() keeps the value, its time zone, the text the API sent and the value as read, so a
     * model kept in a cache still works with TransactionDateTime::of(). \DateTime's own form differs
     * between PHP 8.1 and 8.2, so this class writes its own.
     *
     * @return array{value: string, timezone: string, sentText: string, asRead: string}
     */
    public function __serialize(): array
    {
        return [
            'value' => $this->format('Y-m-d\TH:i:s.uP'),
            'timezone' => $this->getTimezone()->getName(),
            'sentText' => $this->sentText,
            'asRead' => $this->asRead,
        ];
    }

    /**
     * @param array{value: string, timezone: string, sentText: string, asRead: string} $data
     * @throws \Exception when the value cannot be read
     */
    public function __unserialize(array $data): void
    {
        parent::__construct($data['value']);
        $this->setTimezone(new \DateTimeZone($data['timezone']));
        $this->sentText = $data['sentText'];
        $this->asRead = $data['asRead'];
    }
}
