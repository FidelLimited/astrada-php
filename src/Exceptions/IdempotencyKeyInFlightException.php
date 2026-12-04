<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 409 with code IDEMPOTENCY_KEY_IN_FLIGHT: the first request sent with this Idempotency-Key is still
 * running. The SDK retries it with backoff under the same key; this is thrown only when the retries
 * run out. Send the same request again, with the same key, a few seconds later: once the first
 * request finishes, the API answers with its result. After an attempt that got no answer, the
 * 409 can last up to 60 seconds.
 */
class IdempotencyKeyInFlightException extends ConflictException
{
    public const CODE = 'IDEMPOTENCY_KEY_IN_FLIGHT';
}
