<?php

/*
 * Recipe 3: give each of your customers their own subaccount.
 *
 * Cards, transactions and webhooks belong to a subaccount, so one subaccount per end customer
 * keeps each customer's data apart. This finds the customer's subaccount, or makes it on first
 * use, and can be called again and again with the same customer: it never makes a second one.
 *
 * How it stays at one subaccount per customer:
 * - Your database maps your customer reference to the subaccount id. That is checked first.
 * - The subaccount's name is your customer reference. If a run made the subaccount but stopped
 *   before saving the mapping, the next run finds it by name instead of making another. The
 *   subaccount list has no name filter, so that search reads every subaccount: it runs only
 *   when the mapping is missing.
 * - The mapping is saved last, after `$prepare` (register the webhook there: recipe 2), so a
 *   subaccount in your database always has its webhook.
 * - Two calls for the same new customer at the same moment could each make one. Hold a lock on
 *   the customer in your database around this call (a row lock, or a unique pending row).
 *
 * Astrada checks access per account, not per subaccount: your API client can read every
 * subaccount. Before you act for a signed-in user, check in your own database that the
 * subaccount is theirs (recipe 4 does).
 *
 * Scopes: subaccounts:read, subaccounts:write (and webhooks:read, webhooks:write for recipe 2).
 * Environment: sandbox or production.
 *
 * Run it:  php examples/03-subaccount-per-customer.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), CUSTOMER_REFERENCE (your own id for the
 *          customer, such as northwind-travel).
 */

declare(strict_types=1);

namespace Astrada\Examples\SubaccountPerCustomer;

use Astrada\Client;

// cookbook:start directory
/** Your table of customer reference to subaccount id. */
interface CustomerDirectory
{
    public function subaccountFor(string $customerReference): ?string;

    public function saveSubaccount(string $customerReference, string $subaccountId): void;
}

// cookbook:end directory
// cookbook:start subaccount-for-customer
/**
 * Returns the customer's subaccount id, making the subaccount the first time.
 *
 * @param (callable(string): void)|null $prepare called with the subaccount id before it is saved
 */
function subaccountForCustomer(
    Client $client,
    CustomerDirectory $directory,
    string $customerReference,
    ?callable $prepare = null,
): string {
    $saved = $directory->subaccountFor($customerReference);
    if ($saved !== null) {
        return $saved;
    }

    // Not in your database: an earlier run may have made it and stopped before saving.
    $subaccount = null;
    foreach ($client->subaccounts->listAll(limit: 50) as $candidate) {
        if ($candidate->getName() === $customerReference) {
            $subaccount = $candidate;
            break; // stops reading pages
        }
    }

    if ($subaccount === null) {
        // The SDK retries this create under one Idempotency-Key, so a lost answer does not make two.
        $subaccount = $client->subaccounts->create([
            'name' => $customerReference,
            // "*" takes every country your account is set up for on that network. List only the
            // networks your account has: add 'AMEX' => ['countries' => '*'] if Amex is set up for it.
            'configurations' => [
                'VISA' => ['countries' => '*'],
                'MASTERCARD' => ['countries' => '*'],
            ],
        ]);
    }

    $subaccountId = (string) $subaccount->getId();
    if ($prepare !== null) {
        $prepare($subaccountId);
    }
    $directory->saveSubaccount($customerReference, $subaccountId);
    return $subaccountId;
}
// cookbook:end subaccount-for-customer

/** In memory for the demo: a second run finds the subaccount by name. Use your database. */
final class DemoDirectory implements CustomerDirectory
{
    /** @var array<string, string> */
    private array $mapping = [];

    public function subaccountFor(string $customerReference): ?string
    {
        return $this->mapping[$customerReference] ?? null;
    }

    public function saveSubaccount(string $customerReference, string $subaccountId): void
    {
        $this->mapping[$customerReference] = $subaccountId;
    }
}

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function clientFromEnv(): Client
{
    $environment = getenv('ASTRADA_ENVIRONMENT') ?: 'sandbox';
    if (!in_array($environment, ['sandbox', 'production'], true)) {
        stop('ASTRADA_ENVIRONMENT must be sandbox or production');
    }
    // Reads ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and ASTRADA_CLIENT_SECRET.
    return new Client(environment: $environment);
}

function requireEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        stop('Set ' . $name);
    }
    return $value;
}

function main(): void
{
    $subaccountId = subaccountForCustomer(clientFromEnv(), new DemoDirectory(), requireEnv('CUSTOMER_REFERENCE'),
        static function (string $created): void {
            echo 'register the webhook for ', $created, " here (recipe 2: ensureWebhook)\n";
        });
    echo 'subaccount ', $subaccountId, "\n";
}

// Run directly (php examples/03-subaccount-per-customer.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
