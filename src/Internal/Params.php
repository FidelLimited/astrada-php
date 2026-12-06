<?php

declare(strict_types=1);

namespace Astrada\Internal;

use Astrada\Exceptions\ApiValueException;

/**
 * Argument checks of the resource methods, the rules of the Python SDK's astrada/resources.py:
 * ids, required strings, offsets and request bodies are checked before anything is sent, with an
 * ApiValueException naming the argument.
 *
 * @internal
 */
final class Params
{
    /**
     * $value as a UUID string (lower case, with hyphens); null stays null. Takes the forms Python's
     * uuid.UUID takes: 32 hex digits with or without hyphens, in braces, with a urn:uuid: prefix.
     */
    public static function uuid(string $name, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $hex = str_replace(['urn:', 'uuid:'], '', $value);
        $hex = str_replace('-', '', trim($hex, '{}'));
        if (strlen($hex) !== 32 || !ctype_xdigit($hex)) {
            throw new ApiValueException(sprintf('%s must be a UUID, got %s', $name, var_export($value, true)));
        }
        $hex = strtolower($hex);
        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4),
            substr($hex, 16, 4), substr($hex, 20));
    }

    /** A required id: missing raises ApiValueException ("<name> is required"), an invalid one names it. */
    public static function id(string $name, ?string $value): string
    {
        $result = self::uuid($name, $value);
        if ($result === null) {
            throw new ApiValueException($name . ' is required');
        }
        return $result;
    }

    /** A required string parameter: missing or empty raises ApiValueException naming it. */
    public static function text(string $name, ?string $value): string
    {
        if ($value === null || $value === '') {
            throw new ApiValueException(sprintf('%s is required (a non-empty string), got %s', $name, var_export($value, true)));
        }
        return $value;
    }

    /** The offset of a list that pages by offset: $offset, else the cursor of the previous page. */
    public static function offset(?string $cursor, ?int $offset): ?int
    {
        if ($offset !== null) {
            return $offset;
        }
        if ($cursor === null) {
            return null;
        }
        $value = Numbers::parseInt($cursor);
        if ($value === null) {
            throw new ApiValueException(sprintf(
                'this list pages by offset: pass the nextCursor of its previous page, got %s', var_export($cursor, true)));
        }
        return $value;
    }

    /**
     * A request model from the model itself or from an array of its JSON fields (the form the API
     * reference shows). A required field left out of the array (or null), or a value the model
     * refuses, raises ApiValueException naming it.
     *
     * @template M of object
     * @param class-string<M> $class
     * @return M
     */
    public static function body(string $class, mixed $value, string $name = 'params'): object
    {
        if ($value instanceof $class) {
            return $value;
        }
        $short = (new \ReflectionClass($class))->getShortName();
        if ($value === null) {
            throw new ApiValueException(sprintf('%s is required: a %s or an array of its JSON fields', $name, $short));
        }
        if (!is_array($value)) {
            throw new ApiValueException(sprintf('%s must be a %s or an array of its JSON fields, got %s',
                $name, $short, get_debug_type($value)));
        }
        foreach (self::requiredFields($class) as $field) {
            if (!array_key_exists($field, $value) || $value[$field] === null) {
                throw new ApiValueException(sprintf('%s.%s is required', $name, $field));
            }
        }
        self::checkKeys($class, $value, $name);
        $serializer = self::serializer($class);
        try {
            $json = json_decode(json_encode(self::plain($value), JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
            $model = $serializer::deserialize($json, '\\' . ltrim($class, '\\'));
        } catch (\Throwable $e) {
            throw new ApiValueException(sprintf('%s: %s', $name, $e->getMessage()), 0, $e);
        }
        if (!$model instanceof $class) {
            throw new ApiValueException(sprintf('%s is empty', $name));
        }
        if (method_exists($model, 'listInvalidProperties')) {
            $problems = $model->listInvalidProperties();
            if ($problems !== []) {
                throw new ApiValueException(sprintf('%s: %s', $name, implode('; ', $problems)));
            }
        }
        return $model;
    }

    /**
     * The JSON names of a model's required fields: those its empty instance reports as missing.
     * php-nextgen reports each as "'<property>' can't be null"; the message for each of the model's
     * own properties is built and compared whole, so no field name is read out of message text.
     *
     * @param class-string $class
     * @return list<string>
     */
    public static function requiredFields(string $class): array
    {
        $empty = new $class();
        if (!method_exists($empty, 'listInvalidProperties') || !method_exists($class, 'attributeMap')) {
            return [];
        }
        $byProblem = [];
        foreach ($class::attributeMap() as $property => $jsonName) {
            $byProblem["'" . $property . "' can't be null"] = $jsonName;
        }
        $fields = [];
        foreach ($empty->listInvalidProperties() as $problem) {
            $field = $byProblem[(string) $problem] ?? null;
            if ($field !== null) {
                $fields[] = $field;
            }
        }
        return $fields;
    }

    /**
     * Refuse a key the model does not have, at any depth, naming its path. The generated models
     * have no place for other keys, so they would be dropped without a word.
     *
     * @param class-string $class
     * @param array<array-key, mixed> $value
     */
    private static function checkKeys(string $class, array $value, string $path): void
    {
        if (!method_exists($class, 'attributeMap') || !method_exists($class, 'openAPITypes')) {
            return;
        }
        $byJsonName = array_flip($class::attributeMap());
        $types = $class::openAPITypes();
        foreach ($value as $key => $field) {
            $property = $byJsonName[(string) $key] ?? null;
            if ($property === null) {
                throw new ApiValueException(sprintf('%s.%s is not a field of %s (fields: %s)', $path, $key,
                    (new \ReflectionClass($class))->getShortName(), implode(', ', array_keys($byJsonName))));
            }
            $type = ltrim((string) ($types[$property] ?? ''), '\\');
            $list = str_ends_with($type, '[]');
            $type = $list ? substr($type, 0, -2) : $type;
            if (!is_array($field) || !class_exists($type) || !method_exists($type, 'attributeMap')) {
                continue;
            }
            if ($list) {
                foreach ($field as $index => $item) {
                    if (is_array($item)) {
                        self::checkKeys($type, $item, sprintf('%s.%s[%s]', $path, $key, $index));
                    }
                }
            } elseif ($field === [] || !array_is_list($field)) {
                self::checkKeys($type, $field, $path . '.' . $key);
            }
        }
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

    /** Dates as ISO 8601 strings, models as their JSON fields, so the array encodes as JSON. */
    private static function plain(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::ATOM);
        }
        if ($value instanceof \JsonSerializable) {
            return $value->jsonSerialize();
        }
        if (is_array($value)) {
            return array_map([self::class, 'plain'], $value);
        }
        return $value;
    }
}
