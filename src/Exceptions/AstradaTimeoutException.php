<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * The API did not answer in time, after the retries for calls that are safe to repeat.
 * getStatus() is 0.
 */
class AstradaTimeoutException extends AstradaConnectionException
{
}
