<?php

declare(strict_types=1);

namespace Astrada\Webhook;

/**
 * Base64 decoding with the rules of Python's base64.b64decode, which the Python SDK's webhook check
 * uses, so both SDKs accept and refuse the same secrets and signatures.
 *
 * @internal
 */
final class Base64
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';

    /**
     * b64decode(value, validate=True): only the base64 alphabet, padding only at the end and only as
     * much as needed; null when the value breaks a rule.
     */
    public static function strict(string $value): ?string
    {
        // Whole groups of four; the data part all alphabet; at most two '=' and only at the end.
        $data = rtrim($value, '=');
        $padding = strlen($value) - strlen($data);
        if (strlen($value) % 4 !== 0 || $padding > 2 || strspn($data, self::ALPHABET) !== strlen($data)) {
            return null;
        }
        $decoded = base64_decode($value, true);
        return $decoded === false ? null : $decoded;
    }

    /**
     * b64decode(value): characters outside the alphabet are skipped; the data characters must
     * complete a group of four, or be followed by enough padding; null otherwise.
     */
    public static function lenient(string $value): ?string
    {
        $data = '';
        $padsAfterData = 0;
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            if ($char === '=') {
                $padsAfterData++;
            } elseif (str_contains(self::ALPHABET, $char)) {
                $data .= $char;
                $padsAfterData = 0;
            }
        }
        $rest = strlen($data) % 4;
        if ($rest === 1 || ($rest > 1 && $padsAfterData < 4 - $rest)) {
            return null;
        }
        $decoded = base64_decode($data . str_repeat('=', $rest === 0 ? 0 : 4 - $rest), true);
        return $decoded === false ? null : $decoded;
    }
}
