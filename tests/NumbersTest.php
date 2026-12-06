<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Http\RetryPolicy;
use Astrada\Internal\Numbers;
use PHPUnit\Framework\TestCase;

/** Numbers and Retry-After read without regular expressions, with Python's int() and float() rules. */
final class NumbersTest extends TestCase
{
    public function testParseFloatTakesWhatPythonsFloatTakes(): void
    {
        $accepted = [
            '1' => 1.0, '-1' => -1.0, '+2' => 2.0, '1.5' => 1.5, '1.' => 1.0, '.5' => 0.5, '-.5' => -0.5,
            '1e3' => 1000.0, '1E-3' => 0.001, '1.5e+2' => 150.0, '1.e2' => 100.0, '.5e1' => 5.0,
            '1_000' => 1000.0, '1_000.000_5' => 1000.0005, '1e1_0' => 1e10, " \t\n\r\x0b\x0c7 \x0c" => 7.0,
            'inf' => INF, '+Infinity' => INF, '-INF' => -INF, '-infinity' => -INF,
        ];
        foreach ($accepted as $text => $expected) {
            self::assertSame($expected, Numbers::parseFloat((string) $text), var_export($text, true));
        }
        foreach (['nan', 'NaN', '-nan', '+NAN'] as $text) {
            self::assertNan(Numbers::parseFloat($text) ?? 0.0, $text);
        }
        $refused = ['', ' ', '+', '-', '.', 'e3', '1e', '1e+', '1.2.3', '1..2', '_1', '1_', '1__0', '1_.5', '1._5', '1e_5',
            '1e5_', '+-1', '--1', '0x1F', '1 2', "1\0", "\x001", '١', 'infinit', 'infinityy', 'nana', '+-inf', 'in f', '1,5'];
        foreach ($refused as $text) {
            self::assertNull(Numbers::parseFloat($text), var_export($text, true));
        }
    }

    public function testParseIntTakesWhatPythonsIntTakes(): void
    {
        $accepted = ['0' => 0, '42' => 42, '-42' => -42, '+42' => 42, '007' => 7, '-007' => -7, '000' => 0, '1_000' => 1000,
            " \t42\n\x0b\x0c" => 42, '9223372036854775807' => PHP_INT_MAX];
        foreach ($accepted as $text => $expected) {
            self::assertSame($expected, Numbers::parseInt((string) $text), var_export($text, true));
        }
        foreach (['', '+', '-', '1.0', '1e3', '_1', '1_', '1__0', '+-1', '0x10', '1 2', "1\0", '٣', '9223372036854775808'] as $text) {
            self::assertNull(Numbers::parseInt($text), var_export($text, true));
        }
    }

    public function testParseHttpDateNeedsThreeLettersInARow(): void
    {
        self::assertSame(1445412480.0, Numbers::parseHttpDate('Wed, 21 Oct 2015 07:28:00 GMT'));
        self::assertSame(1445412480.0, Numbers::parseHttpDate('  Wednesday, 21-Oct-15 07:28:00 GMT '));
        self::assertSame(1445412480.0, Numbers::parseHttpDate('Wed Oct 21 07:28:00 2015'));
        foreach (['', '120', '1.5', '2015-10-21', 'ab 12', "\xc1\xe1\xe1"] as $text) {
            self::assertNull(Numbers::parseHttpDate($text), var_export($text, true));
        }
    }

    public function testRetryAfterTakesWholeSecondsOrAnHttpDate(): void
    {
        self::assertNull(RetryPolicy::retryAfter(null));
        foreach (['0' => 0.0, '5' => 5.0, ' 120 ' => 120.0, "\t3\r\n" => 3.0, "\x0b\x0c9" => 9.0, '007' => 7.0] as $value => $expected) {
            self::assertSame($expected, RetryPolicy::retryAfter((string) $value), var_export($value, true));
        }
        foreach (['', ' ', '1.5', '-1', '+1', '1 2', "1\0", '٣', 'soon'] as $value) {
            self::assertNull(RetryPolicy::retryAfter($value), var_export($value, true));
        }
        self::assertSame(0.0, RetryPolicy::retryAfter('Wed, 21 Oct 2015 07:28:00 GMT'), 'a date in the past waits nothing');
        $later = RetryPolicy::retryAfter(gmdate('D, d M Y H:i:s', time() + 30) . ' GMT');
        self::assertNotNull($later);
        self::assertGreaterThan(25.0, $later);
    }
}
