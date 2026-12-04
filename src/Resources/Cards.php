<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\CardApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Cards: $client->cards. Pages by offset.
 *
 * @extends Resource<CardApi>
 */
final class Cards extends Resource
{
    /**
     * @param list<string>|null $expand
     * @return Page<Model\Card>
     */
    public function list(
        ?string $country = null,
        ?int $expiryMonth = null,
        ?int $expiryYear = null,
        ?string $subaccountId = null,
        ?string $networkBulkFeedId = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?int $offset = null,
        ?string $correlationId = null,
    ): Page {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        $networkBulkFeedId = Params::uuid('networkBulkFeedId', $networkBulkFeedId);
        $offset = Params::offset($cursor, $offset);
        return $this->run($correlationId, fn () => Pages::page($this->api->listCards(
            country: $country, expiryMonth: $expiryMonth, expiryYear: $expiryYear, subaccountId: $subaccountId,
            networkBulkFeedId: $networkBulkFeedId, expand: $expand, limit: $limit, offset: $offset,
        )));
    }

    /**
     * @param list<string>|null $expand
     * @return \Generator<int, Model\Card>
     */
    public function listAll(
        ?string $country = null,
        ?int $expiryMonth = null,
        ?int $expiryYear = null,
        ?string $subaccountId = null,
        ?string $networkBulkFeedId = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $correlationId = null,
    ): \Generator {
        return Pages::every(fn (?string $cursor) => $this->list(
            country: $country, expiryMonth: $expiryMonth, expiryYear: $expiryYear, subaccountId: $subaccountId,
            networkBulkFeedId: $networkBulkFeedId, expand: $expand, limit: $limit, cursor: $cursor,
            correlationId: $correlationId,
        ));
    }

    /** @param list<string>|null $expand */
    public function get(string $cardId, ?array $expand = null, ?string $correlationId = null): Model\Card
    {
        $id = Params::id('cardId', $cardId);
        return self::expect(Model\Card::class, $this->run($correlationId, fn () => $this->api->getCard($id, $expand)));
    }

    public function getCardholder(string $cardId, ?string $correlationId = null): Model\Cardholder
    {
        $id = Params::id('cardId', $cardId);
        return self::expect(Model\Cardholder::class, $this->run($correlationId, fn () => $this->api->getCardholder($id)));
    }

    /** @param Model\CardholderUpdateParams|array<string, mixed> $params */
    public function updateCardholder(string $cardId, Model\CardholderUpdateParams|array $params, ?string $correlationId = null): Model\Cardholder
    {
        $id = Params::id('cardId', $cardId);
        $body = Params::body(Model\CardholderUpdateParams::class, $params);
        return self::expect(Model\Cardholder::class, $this->run($correlationId, fn () => $this->api->updateCardholder($id, $body)));
    }
}
