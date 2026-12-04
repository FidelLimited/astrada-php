<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * A value the SDK refused before sending anything: a missing or empty id, an id that is not a UUID,
 * a request body without a required field, a path Client::request() does not take.
 */
class ApiValueException extends AstradaException
{
}
