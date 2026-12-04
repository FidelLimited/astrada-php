<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\CardSubscriptionApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Card subscriptions: $client->cardSubscriptions. Pages by offset.
 *
 * @extends Resource<CardSubscriptionApi>
 */
final class CardSubscriptions extends Resource
{
    /**
     * @param list<string>|null $expand
     * @return Page<Model\CardSubscription>
     */
    public function list(
        ?string $subaccountId = null,
        ?string $cardId = null,
        ?string $bankAccountId = null,
        ?string $state = null,
        ?string $networkBulkFeedId = null,
        ?string $companyId = null,
        ?string $legalEntityId = null,
        ?string $legalEntityName = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?int $offset = null,
        ?string $correlationId = null,
    ): Page {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        $cardId = Params::uuid('cardId', $cardId);
        $bankAccountId = Params::uuid('bankAccountId', $bankAccountId);
        $networkBulkFeedId = Params::uuid('networkBulkFeedId', $networkBulkFeedId);
        $offset = Params::offset($cursor, $offset);
        return $this->run($correlationId, fn () => Pages::page($this->api->listCardSubscriptions(
            subaccountId: $subaccountId, cardId: $cardId, bankAccountId: $bankAccountId, state: $state,
            networkBulkFeedId: $networkBulkFeedId, companyId: $companyId, legalEntityId: $legalEntityId,
            legalEntityName: $legalEntityName, limit: $limit, offset: $offset, expand: $expand,
        )));
    }

    /**
     * @param list<string>|null $expand
     * @return \Generator<int, Model\CardSubscription>
     */
    public function listAll(
        ?string $subaccountId = null,
        ?string $cardId = null,
        ?string $bankAccountId = null,
        ?string $state = null,
        ?string $networkBulkFeedId = null,
        ?string $companyId = null,
        ?string $legalEntityId = null,
        ?string $legalEntityName = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $correlationId = null,
    ): \Generator {
        return Pages::every(fn (?string $cursor) => $this->list(
            subaccountId: $subaccountId, cardId: $cardId, bankAccountId: $bankAccountId, state: $state,
            networkBulkFeedId: $networkBulkFeedId, companyId: $companyId, legalEntityId: $legalEntityId,
            legalEntityName: $legalEntityName, expand: $expand, limit: $limit, cursor: $cursor,
            correlationId: $correlationId,
        ));
    }

    /** @param list<string>|null $expand */
    public function get(string $subscriptionId, ?array $expand = null, ?string $correlationId = null): Model\CardSubscription
    {
        $id = Params::id('subscriptionId', $subscriptionId);
        return self::expect(Model\CardSubscription::class, $this->run($correlationId, fn () => $this->api->getCardSubscription($id, $expand)));
    }

    /** @param Model\CardSubscriptionUpdateParams|array<string, mixed> $params */
    public function update(string $subscriptionId, Model\CardSubscriptionUpdateParams|array $params, ?string $correlationId = null): Model\CardSubscription
    {
        $id = Params::id('subscriptionId', $subscriptionId);
        $body = Params::body(Model\CardSubscriptionUpdateParams::class, $params);
        return self::expect(Model\CardSubscription::class, $this->run($correlationId, fn () => $this->api->updateCardSubscription($id, $body)));
    }
}
