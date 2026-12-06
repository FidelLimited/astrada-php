<?php

declare(strict_types=1);

namespace Astrada;

use Astrada\Exceptions\ApiValueException;

/**
 * Amounts between major units (what transactions return: 12.34 USD) and whole minor units (what
 * the sandbox simulations take: 1234), with each currency's decimals from ISO 4217: JPY has none,
 * KWD three, most currencies two. The same rules as the TypeScript SDK's toMinorUnits and
 * fromMinorUnits.
 *
 * Add amounts in minor units: whole numbers add exactly, where floats do not (0.1 + 0.2).
 */
final class Money
{
    /** Currencies whose minor unit is not 1/100 (ISO 4217). Every other currency has 2 decimals. */
    private const MINOR_DIGITS = [
        'BIF' => 0, 'CLP' => 0, 'DJF' => 0, 'GNF' => 0, 'ISK' => 0, 'JPY' => 0, 'KMF' => 0, 'KRW' => 0,
        'PYG' => 0, 'RWF' => 0, 'UGX' => 0, 'UYI' => 0, 'VND' => 0, 'VUV' => 0, 'XAF' => 0, 'XOF' => 0,
        'XPF' => 0,
        'BHD' => 3, 'IQD' => 3, 'JOD' => 3, 'KWD' => 3, 'LYD' => 3, 'OMR' => 3, 'TND' => 3,
        'CLF' => 4, 'UYW' => 4,
    ];

    /**
     * An amount in major units as a whole number of minor units, rounded half away from zero:
     * Money::toMinorUnits(45, 'USD') is 4500, Money::toMinorUnits(12.345, 'USD') is 1235,
     * Money::toMinorUnits(1500, 'JPY') is 1500.
     *
     * @param string $currency a 3-letter ISO 4217 code, any case
     * @throws ApiValueException an amount that is INF or NAN or too large for an int, or a currency
     *     that is not 3 letters
     */
    public static function toMinorUnits(float|int $amount, string $currency): int
    {
        $scale = 10 ** self::digits($currency);
        if (is_int($amount)) {
            $minor = $amount * $scale;
            if (!is_int($minor)) {
                throw new ApiValueException(sprintf('amount %d is too large to count in minor units', $amount));
            }
            return $minor;
        }
        if (!is_finite($amount)) {
            throw new ApiValueException(sprintf('amount must be a finite number (got %s)', var_export($amount, true)));
        }
        // Rounding the scaled value to 6 places first removes float noise such as
        // 0.1 + 0.2 = 0.30000000000000004, as the TypeScript SDK's toFixed(6) does.
        $scaled = round(round(abs($amount) * $scale, 6));
        if ($scaled >= (float) PHP_INT_MAX) {
            throw new ApiValueException(sprintf('amount %s is too large to count in minor units', var_export($amount, true)));
        }
        return ($amount < 0 ? -1 : 1) * (int) $scaled;
    }

    /**
     * A whole number of minor units as an amount in major units: Money::fromMinorUnits(4500, 'USD')
     * is 45.0, Money::fromMinorUnits(1234, 'USD') is 12.34, Money::fromMinorUnits(1500, 'JPY') is
     * 1500.0.
     *
     * @param string $currency a 3-letter ISO 4217 code, any case
     * @throws ApiValueException a currency that is not 3 letters
     */
    public static function fromMinorUnits(int $minor, string $currency): float
    {
        $digits = self::digits($currency);
        return round($minor / 10 ** $digits, $digits);
    }

    /** The decimals of a currency's minor unit; ApiValueException unless it is 3 ASCII letters. */
    /**
     * A whole number of minor units as exact decimal text in major units, trailing zeros dropped
     * (6080 USD is "60.8", 4500 USD is "45", 1999 JPY is "1999"). Integer arithmetic only, so a
     * total of any size prints in full, where a float would round past 14 significant digits.
     */
    public static function toDecimalString(int $minor, string $currency): string
    {
        $digits = self::digits($currency);
        $sign = $minor < 0 ? '-' : '';
        $text = $minor < 0 ? substr((string) $minor, 1) : (string) $minor;
        if ($digits === 0) {
            return $sign . $text;
        }
        $text = str_pad($text, $digits + 1, '0', STR_PAD_LEFT);
        $whole = substr($text, 0, -$digits);
        $fraction = rtrim(substr($text, -$digits), '0');
        return $sign . $whole . ($fraction === '' ? '' : '.' . $fraction);
    }

    private static function digits(string $currency): int
    {
        if (strlen($currency) !== 3 || !ctype_alpha($currency)) {
            throw new ApiValueException(sprintf('currency must be a 3-letter ISO 4217 code (got %s)', var_export($currency, true)));
        }
        return self::MINOR_DIGITS[strtoupper($currency)] ?? 2;
    }
}
