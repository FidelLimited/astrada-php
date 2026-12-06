<?php

declare(strict_types=1);

// Written by scripts/routes.py from the sandbox-only API definition; do not edit.

namespace Astrada\Http;

/**
 * The sandbox-only operations: method and path template, matched against the decoded,
 * lower-case path (see RouteTemplate).
 *
 * @internal
 */
final class SandboxRoutes
{
    /** @var list<array{0: string, 1: string}> */
    public const ROUTES = [
        ['DELETE', '/card-subscriptions/{subscriptionId}'],
        ['DELETE', '/network-bulk-feeds/{networkBulkFeedId}'],
        ['POST', '/simulate/ingestion/amex-gl'],
        ['POST', '/simulate/ingestion/smartdata'],
        ['POST', '/simulate/ingestion/vbds'],
        ['POST', '/simulate/ingestion/vcf'],
        ['POST', '/simulate/transaction/scenario'],
        ['POST', '/simulate/transactions'],
        ['POST', '/simulate/transactions/{transactionId}'],
        ['DELETE', '/subaccounts/{subaccountId}'],
    ];
}
