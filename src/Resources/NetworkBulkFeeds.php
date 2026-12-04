<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\NetworkBulkFeedsApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Network bulk feeds: $client->networkBulkFeeds. Pages by offset. create() takes the network's own
 * params class (NetworkBulkFeedCreateAmex, NetworkBulkFeedCreateMastercard,
 * NetworkBulkFeedCreateVisa) or an array of JSON fields whose `network` picks one.
 *
 * @extends Resource<NetworkBulkFeedsApi>
 */
final class NetworkBulkFeeds extends Resource
{
    private const VARIANTS = [
        'AMEX' => Model\NetworkBulkFeedCreateAmex::class,
        'MASTERCARD' => Model\NetworkBulkFeedCreateMastercard::class,
        'VISA' => Model\NetworkBulkFeedCreateVisa::class,
    ];

    /**
     * @param Model\NetworkBulkFeedCreateAmex|Model\NetworkBulkFeedCreateMastercard|Model\NetworkBulkFeedCreateVisa|Model\NetworkBulkFeedCreateParams|array<string, mixed> $params
     */
    public function create(
        Model\NetworkBulkFeedCreateAmex|Model\NetworkBulkFeedCreateMastercard|Model\NetworkBulkFeedCreateVisa|Model\NetworkBulkFeedCreateParams|array $params,
        ?string $idempotencyKey = null,
        ?string $correlationId = null,
    ): Model\NetworkBulkFeeds {
        if (is_array($params)) {
            // The discriminator (network) picks the variant, then its fields are checked: a missing
            // one is named before anything is sent.
            $params = Variants::byDiscriminator($params, 'network', self::VARIANTS);
        }
        $body = $params instanceof Model\NetworkBulkFeedCreateParams
            ? $params
            : Variants::wrap($params, Model\NetworkBulkFeedCreateParams::class);
        return self::expect(Model\NetworkBulkFeeds::class, $this->run($correlationId, fn () => $this->api->createNetworkBulkFeed($body), $idempotencyKey));
    }

    public function get(string $networkBulkFeedId, ?string $correlationId = null): Model\NetworkBulkFeeds
    {
        $id = Params::id('networkBulkFeedId', $networkBulkFeedId);
        return self::expect(Model\NetworkBulkFeeds::class, $this->run($correlationId, fn () => $this->api->getNetworkBulkFeed($id)));
    }

    /** @return Page<Model\NetworkBulkFeeds> */
    public function list(
        ?string $networkReference = null,
        ?string $subaccountId = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?int $offset = null,
        ?string $correlationId = null,
    ): Page {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        $offset = Params::offset($cursor, $offset);
        return $this->run($correlationId, fn () => Pages::page($this->api->listNetworkBulkFeeds(
            networkReference: $networkReference, subaccountId: $subaccountId, limit: $limit, offset: $offset,
        )));
    }

    /** @return \Generator<int, Model\NetworkBulkFeeds> */
    public function listAll(?string $networkReference = null, ?string $subaccountId = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list(
            networkReference: $networkReference, subaccountId: $subaccountId, limit: $limit, cursor: $cursor,
            correlationId: $correlationId,
        ));
    }

    /** @param Model\NetworkBulkFeedUpdateParams|array<string, mixed> $params */
    public function update(string $networkBulkFeedId, Model\NetworkBulkFeedUpdateParams|array $params, ?string $correlationId = null): Model\NetworkBulkFeeds
    {
        $id = Params::id('networkBulkFeedId', $networkBulkFeedId);
        $body = Params::body(Model\NetworkBulkFeedUpdateParams::class, $params);
        return self::expect(Model\NetworkBulkFeeds::class, $this->run($correlationId, fn () => $this->api->updateNetworkBulkFeed($id, $body)));
    }
}
