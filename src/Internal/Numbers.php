<?php

declare(strict_types=1);

namespace Astrada\Internal;

/**
 * Number and date parsing with the same rules as the Python SDK (which uses Python's int() and
 * float() and the standard library's HTTP-date parser).
 *
 * @internal
 */
final class Numbers
{
    /** The whitespace Python's int() and float() strip (str.strip() of ASCII). */
    private const WHITESPACE = " \t\n\r\x0b\x0c";

    /**
     * Python's float() of a header value: optional surrounding whitespace, a sign, digits with an
     * optional fraction and exponent, or inf/infinity/nan; null for anything else.
     */
    public static function parseFloat(string $value): ?float
    {
        $text = trim($value, self::WHITESPACE);
        $unsigned = $text !== '' && ($text[0] === '+' || $text[0] === '-') ? substr($text, 1) : $text;
        if (self::isDecimal($unsigned)) {
            return (float) str_replace('_', '', $text);
        }
        $word = strtolower($unsigned);
        if ($word === 'inf' || $word === 'infinity') {
            return $text[0] === '-' ? -INF : INF;
        }
        if ($word === 'nan') {
            return NAN;
        }
        return null;
    }

    /**
     * Python's int() of a string: optional surrounding whitespace, a sign, ASCII digits with single
     * underscores between them; null for anything else (or a number too large for PHP's int).
     */
    public static function parseInt(string $value): ?int
    {
        $text = trim($value, self::WHITESPACE);
        $unsigned = $text !== '' && ($text[0] === '+' || $text[0] === '-') ? substr($text, 1) : $text;
        if (!self::isDigits($unsigned)) {
            return null;
        }
        $digits = str_replace('_', '', $text);
        $int = filter_var($digits, FILTER_VALIDATE_INT);
        if ($int === false) {
            // Leading zeros ("007") are valid for Python's int(); filter_var refuses them.
            $sign = $digits[0] === '-' ? -1 : 1;
            $bare = ltrim(ltrim($digits, '+-'), '0');
            if ($bare === '') {
                return 0;
            }
            $int = filter_var($bare, FILTER_VALIDATE_INT);
            if ($int === false) {
                return null;
            }
            return $sign * $int;
        }
        return $int;
    }

    /**
     * Unix time of an HTTP date (Retry-After: Wed, 21 Oct 2015 07:28:00 GMT), or null when the
     * value is not one.
     */
    public static function parseHttpDate(string $value): ?float
    {
        $text = trim($value);
        if (!self::hasThreeLettersInARow($text)) {
            return null;
        }
        foreach (['D, d M Y H:i:s T', 'D, d M Y H:i:s O', 'l, d-M-y H:i:s T', 'D M j H:i:s Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $text, new \DateTimeZone('UTC'));
            if ($date !== false) {
                return (float) $date->getTimestamp();
            }
        }
        return null;
    }
    /**
     * Digits with an optional fraction and exponent, unsigned: `1`, `1.`, `1.5`, `.5`, `1e3`,
     * `1.5E-3`, with single underscores between digits (`1_000.000_1`).
     */
    private static function isDecimal(string $text): bool
    {
        $e = strcspn($text, 'eE');
        if ($e < strlen($text)) {
            $exponent = substr($text, $e + 1);
            if ($exponent !== '' && ($exponent[0] === '+' || $exponent[0] === '-')) {
                $exponent = substr($exponent, 1);
            }
            if (!self::isDigits($exponent)) {
                return false;
            }
            $text = substr($text, 0, $e);
        }
        $dot = strpos($text, '.');
        if ($dot === false) {
            return self::isDigits($text);
        }
        $whole = substr($text, 0, $dot);
        $fraction = substr($text, $dot + 1);
        if ($whole === '') {
            return self::isDigits($fraction);
        }
        return self::isDigits($whole) && ($fraction === '' || self::isDigits($fraction));
    }

    /** One or more ASCII digits, with single underscores between digits (`1_000`). */
    private static function isDigits(string $text): bool
    {
        return $text !== '' && ctype_digit(str_replace('_', '', $text)) && $text[0] !== '_'
            && !str_ends_with($text, '_') && !str_contains($text, '__');
    }

    /** Whether three ASCII letters stand next to each other somewhere in $text (a month or day name). */
    private static function hasThreeLettersInARow(string $text): bool
    {
        $run = 0;
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $ord = ord($text[$i]) | 0x20;
            $run = $ord >= 0x61 && $ord <= 0x7a ? $run + 1 : 0;
            if ($run === 3) {
                return true;
            }
        }
        return false;
    }
}
