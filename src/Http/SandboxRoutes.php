<?php

declare(strict_types=1);

// Written by scripts/routes.py from the sandbox-only API definition; do not edit.

namespace Astrada\Http;

/**
 * The sandbox-only operations: method and a pattern for the decoded, lower-case path.
 *
 * @internal
 */
final class SandboxRoutes
{
    /** @var list<array{0: string, 1: string}> */
    public const ROUTES = [
        ['DELETE', '#^/card\\-subscriptions/[^/]+$#'], // /card-subscriptions/{subscriptionId}
        ['DELETE', '#^/network\\-bulk\\-feeds/[^/]+$#'], // /network-bulk-feeds/{networkBulkFeedId}
        ['POST', '#^/simulate/ingestion/amex\\-gl$#'], // /simulate/ingestion/amex-gl
        ['POST', '#^/simulate/ingestion/smartdata$#'], // /simulate/ingestion/smartdata
        ['POST', '#^/simulate/ingestion/vbds$#'], // /simulate/ingestion/vbds
        ['POST', '#^/simulate/ingestion/vcf$#'], // /simulate/ingestion/vcf
        ['POST', '#^/simulate/transaction/scenario$#'], // /simulate/transaction/scenario
        ['POST', '#^/simulate/transactions$#'], // /simulate/transactions
        ['POST', '#^/simulate/transactions/[^/]+$#'], // /simulate/transactions/{transactionId}
        ['DELETE', '#^/subaccounts/[^/]+$#'], // /subaccounts/{subaccountId}
    ];
}
