<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Banking\Api\BankSubscriptionsApi;
use Astrada\Banking\Model;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Page;

/**
 * Bank subscriptions (Banking API): $client->bankSubscriptions.
 *
 * @extends Resource<BankSubscriptionsApi>
 */
final class BankSubscriptions extends Resource
{
    public function get(string $bankSubscriptionId, ?string $correlationId = null): Model\BankSubscription
    {
        $id = Params::id('bankSubscriptionId', $bankSubscriptionId);
        return self::expect(Model\BankSubscription::class, $this->run($correlationId, fn () => $this->api->getBankSubscription($id)));
    }

    public function getByConnection(string $connectionId, ?string $correlationId = null): Model\BankSubscription
    {
        $id = Params::text('connectionId', $connectionId);
        return self::expect(Model\BankSubscription::class, $this->run($correlationId, fn () => $this->api->getBankSubscriptionByConnection($id)));
    }

    /** @return Page<Model\BankSubscription> */
    public function list(?string $subaccountId = null, ?string $state = null, ?string $connectionId = null, ?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listBankSubscriptions($subaccountId, $state, $connectionId, $limit, $cursor)));
    }

    /** @return \Generator<int, Model\BankSubscription> */
    public function listAll(?string $subaccountId = null, ?string $state = null, ?string $connectionId = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list($subaccountId, $state, $connectionId, $limit, $cursor, $correlationId));
    }
}
