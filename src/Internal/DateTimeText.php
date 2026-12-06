<?php

declare(strict_types=1);

namespace Astrada\Internal;

/**
 * Splits ISO 8601 date and time text into its parts by position, with no regular expressions.
 * Each caller then says which parts it needs and hands the text to DateTimeImmutable.
 *
 * @internal
 */
final class DateTimeText
{
    /**
     * The parts of `YYYY-MM-DD<sep>HH:MM[:SS][.fraction][offset]`, where <sep> is any one character
     * (the caller checks it), the fraction is one or more digits, and the offset is `Z`, `z`,
     * `+hh:mm`, `+hhmm`, `-hh:mm` or `-hhmm`. Null when the text has any other shape, including
     * anything after the offset. Digits are ASCII only.
     *
     * @return array{date: string, separator: string, clock: string, seconds: ?string, fraction: ?string, offset: ?string}|null
     */
    public static function split(string $text): ?array
    {
        if (strlen($text) < 16) {
            return null;
        }
        $date = substr($text, 0, 10);
        $clock = substr($text, 11, 5);
        if (!self::digitsAt($date, [0, 1, 2, 3, 5, 6, 8, 9]) || $date[4] !== '-' || $date[7] !== '-'
            || !self::digitsAt($clock, [0, 1, 3, 4]) || $clock[2] !== ':') {
            return null;
        }
        $rest = substr($text, 16);
        $seconds = null;
        if (str_starts_with($rest, ':')) {
            $seconds = substr($rest, 1, 2);
            if (strlen($seconds) !== 2 || !ctype_digit($seconds)) {
                return null;
            }
            $rest = substr($rest, 3);
        }
        $fraction = null;
        if (str_starts_with($rest, '.')) {
            $length = strspn($rest, '0123456789', 1);
            if ($length === 0) {
                return null;
            }
            $fraction = substr($rest, 1, $length);
            $rest = substr($rest, 1 + $length);
        }
        if ($rest !== '' && !self::isOffset($rest)) {
            return null;
        }
        return [
            'date' => $date,
            'separator' => $text[10],
            'clock' => $clock,
            'seconds' => $seconds,
            'fraction' => $fraction,
            'offset' => $rest === '' ? null : $rest,
        ];
    }

    /** `Z`, `z`, or a sign, two digits, an optional colon and two digits. */
    private static function isOffset(string $text): bool
    {
        if ($text === 'Z' || $text === 'z') {
            return true;
        }
        if ($text[0] !== '+' && $text[0] !== '-') {
            return false;
        }
        $digits = strlen($text) === 6 && $text[3] === ':' ? substr($text, 1, 2) . substr($text, 4) : substr($text, 1);
        return strlen($digits) === 4 && ctype_digit($digits);
    }

    /** @param list<int> $positions */
    private static function digitsAt(string $text, array $positions): bool
    {
        foreach ($positions as $position) {
            if (!ctype_digit($text[$position])) {
                return false;
            }
        }
        return true;
    }
}
