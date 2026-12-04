<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * 401 from the API: the token is missing, expired or revoked.
 */
class UnauthorizedException extends AuthenticationException
{
}
