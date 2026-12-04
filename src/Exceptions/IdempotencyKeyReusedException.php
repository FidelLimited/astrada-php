<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 422 with code IDEMPOTENCY_KEY_REUSED: this Idempotency-Key was already used with a different
 * request body. Never retried: send the new body with a new key.
 */
class IdempotencyKeyReusedException extends UnprocessableEntityException
{
    public const CODE = 'IDEMPOTENCY_KEY_REUSED';
}
