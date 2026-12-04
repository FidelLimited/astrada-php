<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 429 Too Many Requests, after the SDK's own retries. getRetryAfterSeconds() is the number of
 * seconds the API asked to wait, when it said.
 */
class RateLimitException extends ApiException
{
}
