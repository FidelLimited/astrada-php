<?php

declare(strict_types=1);

namespace Astrada;

use Astrada\Exceptions\ApiValueException;

/**
 * The Astrada environments. Pass 'sandbox' or 'production' (or one of the constants) as
 * `environment` to Client. Sandbox and production have separate accounts and credentials:
 * credentials made in one do not sign in to the other.
 */
final class Environment
{
    public const SANDBOX = 'https://api.sandbox.astrada.co';
    public const PRODUCTION = 'https://api.astrada.co';

    private const NAMES = [
        'sandbox' => self::SANDBOX,
        'production' => self::PRODUCTION,
    ];

    /**
     * 'sandbox' or 'production' for $environment (any case, or one of the constants).
     *
     * @throws ApiValueException for any other value
     */
    public static function name(string $environment): string
    {
        $value = strtolower(trim($environment));
        $byUrl = array_flip(self::NAMES);
        $value = $byUrl[rtrim($value, '/')] ?? $value;
        if (!isset(self::NAMES[$value])) {
            throw new ApiValueException(sprintf(
                'environment must be "sandbox" or "production", not %s. For another base URL (a proxy '
                . 'or a local mock) pass baseUrl as well.',
                var_export($environment, true),
            ));
        }
        return $value;
    }

    /** The base URL of 'sandbox' or 'production'. */
    public static function baseUrl(string $environment): string
    {
        return self::NAMES[self::name($environment)];
    }
}
