<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * mintSdkAccessToken()'s token carries scopes outside $allowedScopes, or the sign-in did not say
 * which scopes it carries. The token is not returned.
 */
class UnexpectedScopesException extends AstradaException
{
    /** @param list<string> $extraScopes */
    public function __construct(private readonly array $extraScopes, string $message)
    {
        parent::__construct($message);
    }

    /** @return list<string> the extra scopes, sorted (empty when the sign-in stated none) */
    public function getExtraScopes(): array
    {
        return $this->extraScopes;
    }
}
