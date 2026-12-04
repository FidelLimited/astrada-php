<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * No answer from the API: the host could not be reached, TLS failed or the call timed out.
 * getStatus() is 0. Calls that are safe to repeat were already retried before this was thrown.
 */
class AstradaConnectionException extends ApiException
{
}
