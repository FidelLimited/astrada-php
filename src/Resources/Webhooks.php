<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\WebhooksApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Webhook endpoints: $client->webhooks. To receive deliveries, see Astrada\Webhook\WebhookHandler.
 *
 * @extends Resource<WebhooksApi>
 */
final class Webhooks extends Resource
{
    /** @param Model\WebhookCreateParams|array<string, mixed> $params */
    public function create(Model\WebhookCreateParams|array $params, ?string $idempotencyKey = null, ?string $correlationId = null): Model\WebhookCreateResult
    {
        $body = Params::body(Model\WebhookCreateParams::class, $params);
        return self::expect(Model\WebhookCreateResult::class, $this->run($correlationId, fn () => $this->api->createWebhook($body), $idempotencyKey));
    }

    public function get(string $webhookId, ?string $correlationId = null): Model\Webhook
    {
        $id = Params::id('webhookId', $webhookId);
        return self::expect(Model\Webhook::class, $this->run($correlationId, fn () => $this->api->getWebhook($id)));
    }

    /** @return Page<Model\Webhook> */
    public function list(?string $subaccountId = null, ?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listWebhooks($subaccountId, $limit, $cursor)));
    }

    /** @return \Generator<int, Model\Webhook> */
    public function listAll(?string $subaccountId = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list($subaccountId, $limit, $cursor, $correlationId));
    }

    /** @param Model\WebhookUpdateParams|array<string, mixed> $params */
    public function update(string $webhookId, Model\WebhookUpdateParams|array $params, ?string $correlationId = null): Model\Webhook
    {
        $id = Params::id('webhookId', $webhookId);
        $body = Params::body(Model\WebhookUpdateParams::class, $params);
        return self::expect(Model\Webhook::class, $this->run($correlationId, fn () => $this->api->updateWebhook($id, $body)));
    }

    public function delete(string $webhookId, ?string $correlationId = null): void
    {
        $id = Params::id('webhookId', $webhookId);
        $this->run($correlationId, fn () => $this->api->deleteWebhook($id));
    }
}
