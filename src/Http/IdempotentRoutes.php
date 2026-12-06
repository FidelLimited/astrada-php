<?php

declare(strict_types=1);

// Written by scripts/routes.py from the API definitions; do not edit.

namespace Astrada\Http;

/**
 * The operations whose definition declares an Idempotency-Key header, per API: the client
 * sends a key on them and retries them under that key (see IdempotencyPolicy). Each path
 * template is matched with RouteTemplate.
 *
 * @internal
 */
final class IdempotentRoutes
{
    /** @var array<string, list<array{0: string, 1: string}>> method and path template, per API */
    public const ROUTES = [
        'main' => [
            ['POST', '/enrollment-links'],
            ['POST', '/network-bulk-confirmations'],
            ['POST', '/network-bulk-enrollments'],
            ['POST', '/network-bulk-feeds'],
            ['POST', '/subaccounts'],
            ['POST', '/subaccounts/{subaccountId}/team-link'],
            ['POST', '/webhooks'],
        ],
        'banking' => [
        ],
    ];
}
