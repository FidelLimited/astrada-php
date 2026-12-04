<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * The credentials were refused. Thrown when the sign-in (the OAuth2 token request) fails, with
 * the token endpoint's own message in getDetail() and its error in getErrorCode() (for example
 * invalid_client), and, as the subclass UnauthorizedException, when the API answers 401.
 */
class AuthenticationException extends ApiException
{
}
