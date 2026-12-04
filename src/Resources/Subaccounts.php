<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\SubaccountsApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Subaccounts: $client->subaccounts.
 *
 * @extends Resource<SubaccountsApi>
 */
final class Subaccounts extends Resource
{
    /** @return Page<Model\Subaccount> */
    public function list(?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        return $this->run($correlationId, fn () => Pages::page($this->api->listSubaccounts(cursor: $cursor, limit: $limit)));
    }

    /** @return \Generator<int, Model\Subaccount> */
    public function listAll(?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list(limit: $limit, cursor: $cursor, correlationId: $correlationId));
    }

    public function get(string $subaccountId, ?string $correlationId = null): Model\Subaccount
    {
        return self::expect(Model\Subaccount::class, $this->run($correlationId, fn () => $this->api->getSubaccount(Params::id('subaccountId', $subaccountId))));
    }

    /** @param Model\SubaccountCreateParams|array<string, mixed> $params */
    public function create(Model\SubaccountCreateParams|array $params, ?string $idempotencyKey = null, ?string $correlationId = null): Model\Subaccount
    {
        // The body is required (the API refuses a subaccount without name and configurations).
        $body = Params::body(Model\SubaccountCreateParams::class, $params);
        return self::expect(Model\Subaccount::class, $this->run($correlationId, fn () => $this->api->createSubaccount($body), $idempotencyKey));
    }

    /** @param Model\SubaccountUpdateParams|array<string, mixed> $params */
    public function update(string $subaccountId, Model\SubaccountUpdateParams|array $params, ?string $correlationId = null): Model\SubaccountUpdateResult
    {
        $id = Params::id('subaccountId', $subaccountId);
        $body = Params::body(Model\SubaccountUpdateParams::class, $params);
        return self::expect(Model\SubaccountUpdateResult::class, $this->run($correlationId, fn () => $this->api->updateSubaccount($id, $body)));
    }
}
