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
    /**
     * Python's float() of a header value: optional surrounding whitespace, a sign, digits with an
     * optional fraction and exponent, or inf/infinity/nan; null for anything else.
     */
    public static function parseFloat(string $value): ?float
    {
        $text = trim($value, " \t\n\r\x0b\x0c");
        if (preg_match('/^[+-]?(?:\d(?:_?\d)*(?:\.(?:\d(?:_?\d)*)?)?|\.\d(?:_?\d)*)(?:[eE][+-]?\d(?:_?\d)*)?$/', $text)) {
            return (float) str_replace('_', '', $text);
        }
        if (preg_match('/^([+-]?)(inf|infinity)$/i', $text, $m)) {
            return $m[1] === '-' ? -INF : INF;
        }
        if (preg_match('/^[+-]?nan$/i', $text)) {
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
        $text = trim($value, " \t\n\r\x0b\x0c");
        if (!preg_match('/^[+-]?\d(?:_?\d)*$/', $text)) {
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
        if ($text === '' || !preg_match('/[A-Za-z]{3}/', $text)) {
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
}
