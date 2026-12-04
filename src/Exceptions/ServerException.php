<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 5xx: the API failed. Calls that are safe to repeat were already retried.
 */
class ServerException extends ApiException
{
}
