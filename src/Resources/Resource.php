<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Http\Transport;

/**
 * A namespace over one generated API class. Each method sends `correlationId:` (default: a new UUID
 * per request) as x-correlation-id, and the creates take `idempotencyKey:`.
 *
 * @template A of object
 */
abstract class Resource
{
    /** @param A $api */
    public function __construct(protected readonly object $api, protected readonly Transport $transport)
    {
    }

    /**
     * The generated API class under this namespace (for its *WithHttpInfo methods).
     *
     * @return A
     */
    public function api(): object
    {
        return $this->api;
    }

    /**
     * $value when it is a $class; the generated method's other return types are error bodies, which
     * the transport throws as exceptions before they get here.
     *
     * @template M of object
     * @param class-string<M> $class
     * @return M
     */
    protected static function expect(string $class, mixed $value): object
    {
        if (!$value instanceof $class) {
            throw new \Astrada\Exceptions\ResponseValidationException(sprintf(
                'Expected a %s, got %s', (new \ReflectionClass($class))->getShortName(), get_debug_type($value)));
        }
        return $value;
    }

    /**
     * @template T
     * @param callable(): T $call
     * @return T
     */
    protected function run(?string $correlationId, callable $call, ?string $idempotencyKey = null): mixed
    {
        return $this->transport->with(['correlationId' => $correlationId, 'idempotencyKey' => $idempotencyKey], $call);
    }
}
