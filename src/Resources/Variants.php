<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\ResponseValidationException;
use Astrada\Internal\Params;

/**
 * oneOf bodies and results. php-nextgen makes one class with every variant's fields for a oneOf;
 * the resource methods take and give the variants themselves, as the Python SDK does.
 *
 * @internal
 */
final class Variants
{
    /**
     * The variant a oneOf body's discriminator names, built from the array (missing fields named).
     *
     * @param array<string, mixed> $value
     * @param array<string, class-string> $variants discriminator value => variant class
     */
    public static function byDiscriminator(array $value, string $discriminator, array $variants): object
    {
        $kind = $value[$discriminator] ?? null;
        if ($kind === null || $kind === '') {
            throw new ApiValueException(sprintf('params.%s is required: one of %s', $discriminator, implode(', ', array_keys($variants))));
        }
        if (!is_string($kind) || !isset($variants[$kind])) {
            throw new ApiValueException(sprintf('params.%s must be one of %s, got %s',
                $discriminator, implode(', ', array_keys($variants)), var_export($kind, true)));
        }
        return Params::body($variants[$kind], $value);
    }

    /**
     * A oneOf body with no discriminator must have every required field of at least one variant;
     * else ApiValueException naming each variant's fields.
     *
     * @param array<string, mixed> $value
     * @param list<class-string> $variants
     */
    public static function needsAVariant(string $operation, array $value, array $variants): void
    {
        $needs = [];
        foreach ($variants as $variant) {
            $required = Params::requiredFields($variant);
            $complete = true;
            foreach ($required as $key) {
                if (!array_key_exists($key, $value) || $value[$key] === null) {
                    $complete = false;
                }
            }
            if ($complete) {
                return;
            }
            $needs[] = sprintf('"%s" (%s)', implode('", "', $required), (new \ReflectionClass($variant))->getShortName());
        }
        throw new ApiValueException(sprintf('%s: the body needs %s', $operation, implode(' or ', $needs)));
    }

    /**
     * $model (a variant) as the generated oneOf class $wrapper, for the generated API method.
     *
     * @template W of object
     * @param class-string<W> $wrapper
     * @return W
     */
    public static function wrap(object $model, string $wrapper): object
    {
        $serializer = self::serializer($wrapper);
        $json = json_decode(json_encode($model, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
        $result = $serializer::deserialize($json, '\\' . $wrapper);
        assert($result instanceof $wrapper);
        return $result;
    }

    /**
     * The variant of a oneOf result: $ifKey when the answer has the field $key, else $otherwise.
     *
     * @template A of object
     * @template B of object
     * @param class-string<A> $ifKey
     * @param class-string<B> $otherwise
     * @return A|B
     */
    public static function pick(mixed $result, string $key, string $ifKey, string $otherwise): object
    {
        if ($result instanceof $ifKey || $result instanceof $otherwise) {
            return $result;
        }
        if (!is_object($result) || !method_exists($result, 'jsonSerialize')) {
            throw new ResponseValidationException(sprintf('The answer is not a %s or a %s',
                (new \ReflectionClass($ifKey))->getShortName(), (new \ReflectionClass($otherwise))->getShortName()));
        }
        $json = json_decode(json_encode($result, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
        $class = is_object($json) && property_exists($json, $key) ? $ifKey : $otherwise;
        $serializer = self::serializer($class);
        $picked = $serializer::deserialize($json, '\\' . $class);
        assert($picked instanceof $class);
        return $picked;
    }

    /** @param class-string $class */
    private static function serializer(string $class): string
    {
        foreach (['Astrada\\Banking\\', 'Astrada\\Sandbox\\'] as $prefix) {
            if (str_starts_with(ltrim($class, '\\'), $prefix)) {
                return $prefix . 'ObjectSerializer';
            }
        }
        return 'Astrada\\ObjectSerializer';
    }
}
