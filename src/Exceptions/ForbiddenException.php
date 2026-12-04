<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 403 Forbidden: often a scope the API client does not have.
 */
class ForbiddenException extends ApiException
{
}
