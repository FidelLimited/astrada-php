<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\SubaccountPerCustomer\CustomerDirectory;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\SubaccountPerCustomer\subaccountForCustomer;

require_once Cookbook::EXAMPLES . '/03-subaccount-per-customer.php';

/** examples/03-subaccount-per-customer.php: the same cases as the other SDKs' recipe tests. */
final class Recipe03SubaccountPerCustomerTest extends TestCase
{
    public function testASavedCustomerMakesNoCall(): void
    {
        $api = new MockApi();
        $directory = new TestDirectory(['northwind-travel' => Cookbook::SUBACCOUNT]);
        self::assertSame(Cookbook::SUBACCOUNT, subaccountForCustomer($api->client, $directory, 'northwind-travel'));
        self::assertSame([], $api->calls);
        self::assertSame([], $api->logins);
    }

    public function testANewCustomerIsCreatedPreparedThenSaved(): void
    {
        $api = new MockApi();
        $api->respond('listSubaccounts', handler: static fn (MockCall $call): array => $call->query('cursor') === 'next'
            ? [200, Cookbook::page('subaccounts', [self::subaccount(Cookbook::OTHER_SUBACCOUNT, 'contoso-ltd')])]
            : [200, Cookbook::page('subaccounts', [self::subaccount('00000000-0000-4000-8000-0000000000a3', 'fabrikam')], '/subaccounts?limit=50&cursor=next')]);
        $api->respond('createSubaccount', handler: static fn (MockCall $call): array => [201, self::subaccount(Cookbook::SUBACCOUNT, $call->body['name'])]);
        $directory = new TestDirectory();
        $found = subaccountForCustomer($api->client, $directory, 'northwind-travel',
            static function (string $created) use ($directory): void {
                $directory->log[] = 'prepare ' . $created;
            });
        self::assertSame(Cookbook::SUBACCOUNT, $found);
        self::assertSame(['listSubaccounts', 'listSubaccounts', 'createSubaccount'], $api->operations());
        self::assertSame('50', $api->calls[0]->query('limit'));
        self::assertSame(['name' => 'northwind-travel', 'configurations' => [
            'VISA' => ['countries' => '*'], 'MASTERCARD' => ['countries' => '*']]], $api->calls[2]->body);
        self::assertNotSame('', $api->calls[2]->headers['idempotency-key'] ?? '');
        // The webhook (prepare) comes before the save, so a saved subaccount always has one.
        self::assertSame(['prepare ' . Cookbook::SUBACCOUNT, 'save northwind-travel ' . Cookbook::SUBACCOUNT], $directory->log);
    }

    public function testMadeBeforeButNotSavedIsFoundByName(): void
    {
        $api = new MockApi();
        $api->respond('listSubaccounts', 200, Cookbook::page('subaccounts', [self::subaccount(Cookbook::SUBACCOUNT, 'northwind-travel')], '/subaccounts?cursor=more'));
        $directory = new TestDirectory();
        self::assertSame(Cookbook::SUBACCOUNT, subaccountForCustomer($api->client, $directory, 'northwind-travel',
            static function (string $created) use ($directory): void {
                $directory->log[] = 'prepare ' . $created;
            }));
        // Found on the first page: the scan stops there, and nothing is made twice.
        self::assertSame(['listSubaccounts'], $api->operations());
        self::assertSame(['prepare ' . Cookbook::SUBACCOUNT, 'save northwind-travel ' . Cookbook::SUBACCOUNT], $directory->log);
    }

    /** @return array<string, mixed> */
    private static function subaccount(string $id, string $name): array
    {
        $body = Cookbook::recorded('GET_subaccounts.200.json')['_embedded']['subaccounts'][0];
        return array_replace($body, ['id' => $id, 'name' => $name, '_links' => ['self' => ['href' => '/subaccounts/' . $id]]]);
    }
}

final class TestDirectory implements CustomerDirectory
{
    /** @var list<string> */
    public array $log = [];

    /** @param array<string, string> $mapping */
    public function __construct(public array $mapping = [])
    {
    }

    public function subaccountFor(string $customerReference): ?string
    {
        return $this->mapping[$customerReference] ?? null;
    }

    public function saveSubaccount(string $customerReference, string $subaccountId): void
    {
        $this->log[] = 'save ' . $customerReference . ' ' . $subaccountId;
        $this->mapping[$customerReference] = $subaccountId;
    }
}
