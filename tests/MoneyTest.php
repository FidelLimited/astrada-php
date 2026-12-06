<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\ApiValueException;
use Astrada\Money;
use PHPUnit\Framework\TestCase;

/** Astrada\Money: the same results as the TypeScript SDK's toMinorUnits and fromMinorUnits. */
final class MoneyTest extends TestCase
{
    public function testToMinorUnitsScalesByTheCurrencysDecimalsAndRoundsHalfAwayFromZero(): void
    {
        self::assertSame(4500, Money::toMinorUnits(45, 'USD'));
        self::assertSame(4500, Money::toMinorUnits(45.0, 'usd'));
        self::assertSame(1234, Money::toMinorUnits(12.34, 'USD'));
        self::assertSame(1500, Money::toMinorUnits(1500, 'JPY'));
        self::assertSame(1235, Money::toMinorUnits(1234.5, 'JPY'));
        self::assertSame(12345, Money::toMinorUnits(12.345, 'KWD'));
        self::assertSame(12345, Money::toMinorUnits(1.2345, 'CLF'));
        self::assertSame(30, Money::toMinorUnits(0.1 + 0.2, 'USD'), '0.30000000000000004 is 30 cents');
        self::assertSame(1235, Money::toMinorUnits(12.345, 'USD'), '1234.4999999999998 after scaling is 1234.5, so 1235');
        self::assertSame(101, Money::toMinorUnits(1.005, 'USD'));
        self::assertSame(268, Money::toMinorUnits(2.675, 'USD'));
        self::assertSame(1, Money::toMinorUnits(0.005, 'USD'));
        self::assertSame(-1, Money::toMinorUnits(-0.005, 'USD'));
        self::assertSame(-550, Money::toMinorUnits(-5.5, 'USD'));
        self::assertSame(0, Money::toMinorUnits(-0.0, 'USD'));
        self::assertSame(0, Money::toMinorUnits(0.004, 'USD'));
        self::assertSame(0, Money::toMinorUnits(1.0E-5, 'USD'));
        self::assertSame(100_000_000_000_000_000, Money::toMinorUnits(1.0E+15, 'USD'));
        self::assertSame(250, Money::toMinorUnits(2.5, 'EUR'), 'an unlisted currency has 2 decimals');
    }

    public function testFromMinorUnits(): void
    {
        self::assertSame(45.0, Money::fromMinorUnits(4500, 'USD'));
        self::assertSame(12.34, Money::fromMinorUnits(1234, 'USD'));
        self::assertSame(-0.25, Money::fromMinorUnits(-25, 'usd'));
        self::assertSame(1500.0, Money::fromMinorUnits(1500, 'JPY'));
        self::assertSame(1.005, Money::fromMinorUnits(1005, 'KWD'));
        self::assertSame(0.3, Money::fromMinorUnits(Money::toMinorUnits(0.1, 'USD') + Money::toMinorUnits(0.2, 'USD'), 'USD'));
        self::assertSame(0.0, Money::fromMinorUnits(0, 'CLF'));
    }

    public function testRefusesAmountsThatAreNotFiniteOrTooLarge(): void
    {
        foreach ([INF, -INF, NAN, 1.0E+17, -1.0E+17] as $amount) {
            try {
                Money::toMinorUnits($amount, 'USD');
                self::fail('expected ApiValueException for ' . var_export($amount, true));
            } catch (ApiValueException) {
                self::addToAssertionCount(1);
            }
        }
        $this->expectException(ApiValueException::class);
        Money::toMinorUnits(PHP_INT_MAX, 'USD');
    }

    public function testRefusesACurrencyThatIsNotThreeLetters(): void
    {
        foreach (['', 'US', 'USDD', 'US1', 'U$D', ' USD', 'ÜSD', "US\0"] as $currency) {
            foreach ([static fn () => Money::toMinorUnits(1, $currency), static fn () => Money::fromMinorUnits(1, $currency)] as $call) {
                try {
                    $call();
                    self::fail('expected ApiValueException for ' . json_encode($currency));
                } catch (ApiValueException $e) {
                    self::assertStringContainsString('3-letter ISO 4217 code', $e->getMessage());
                }
            }
        }
    }

    public function testToDecimalStringIsExactAtAnySize(): void
    {
        self::assertSame('60.8', Money::toDecimalString(6080, 'USD'));
        self::assertSame('45', Money::toDecimalString(4500, 'USD'));
        self::assertSame('0.05', Money::toDecimalString(5, 'USD'));
        self::assertSame('-0.25', Money::toDecimalString(-25, 'usd'));
        self::assertSame('0', Money::toDecimalString(0, 'USD'));
        self::assertSame('1999', Money::toDecimalString(1999, 'JPY'));
        self::assertSame('1.234', Money::toDecimalString(1234, 'KWD'));
        // A float would print this as 1234567890123.5 (precision 14).
        self::assertSame('1234567890123.45', Money::toDecimalString(123456789012345, 'USD'));
        self::assertSame('-92233720368547758.08', Money::toDecimalString(PHP_INT_MIN, 'USD'));
    }
}
