<?php

declare(strict_types=1);

namespace Astrada\Auth;

/** An OAuth2 access token from the token endpoint. */
final class AccessToken
{
    public function __construct(
        public readonly string $accessToken,
        public readonly ?string $tokenType,
        public readonly int $expiresIn,
        public readonly ?string $scope = null,
    ) {
    }
}
