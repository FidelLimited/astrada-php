<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Banking\Api\BankLinksApi;
use Astrada\Banking\Model;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Page;

/**
 * Bank links (Banking API): $client->bankLinks. Bank link ids are strings.
 *
 * @extends Resource<BankLinksApi>
 */
final class BankLinks extends Resource
{
    /**
     * $idempotencyKey only adds the header while the Banking API's definition declares none for
     * this operation (then the create is not retried).
     *
     * @param Model\BankLinkCreateParams|array<string, mixed> $params
     */
    public function create(Model\BankLinkCreateParams|array $params, ?string $idempotencyKey = null, ?string $correlationId = null): Model\BankLink
    {
        $body = Params::body(Model\BankLinkCreateParams::class, $params);
        return self::expect(Model\BankLink::class, $this->run($correlationId, fn () => $this->api->createBankLink($body), $idempotencyKey));
    }

    public function get(string $bankLinkId, ?string $correlationId = null): Model\BankLink
    {
        $id = Params::text('bankLinkId', $bankLinkId);
        return self::expect(Model\BankLink::class, $this->run($correlationId, fn () => $this->api->getBankLink($id)));
    }

    /** @return Page<Model\BankLink> */
    public function list(?string $subaccountId = null, ?string $state = null, ?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listBankLinks($subaccountId, $state, $limit, $cursor)));
    }

    /** @return \Generator<int, Model\BankLink> */
    public function listAll(?string $subaccountId = null, ?string $state = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list($subaccountId, $state, $limit, $cursor, $correlationId));
    }

    /** @param Model\BankLinkUpdateParams|array<string, mixed> $params */
    public function update(string $bankLinkId, Model\BankLinkUpdateParams|array $params, ?string $correlationId = null): Model\BankLink
    {
        $id = Params::text('bankLinkId', $bankLinkId);
        $body = Params::body(Model\BankLinkUpdateParams::class, $params);
        return self::expect(Model\BankLink::class, $this->run($correlationId, fn () => $this->api->updateBankLink($id, $body)));
    }

    public function delete(string $bankLinkId, ?string $correlationId = null): void
    {
        $id = Params::text('bankLinkId', $bankLinkId);
        $this->run($correlationId, fn () => $this->api->deleteBankLink($id));
    }

    /** @param Model\BankLinkSyncParams|array<string, mixed>|null $params */
    public function sync(string $bankLinkId, Model\BankLinkSyncParams|array|null $params = null, ?string $correlationId = null): Model\BankLinkSyncResult
    {
        $id = Params::text('bankLinkId', $bankLinkId);
        $body = $params === null ? null : Params::body(Model\BankLinkSyncParams::class, $params);
        return self::expect(Model\BankLinkSyncResult::class, $this->run($correlationId, fn () => $this->api->syncBankLink($id, $body)));
    }
}
