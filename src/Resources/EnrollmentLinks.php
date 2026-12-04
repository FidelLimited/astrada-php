<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\EnrollmentLinksApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Enrollment links: $client->enrollmentLinks.
 *
 * @extends Resource<EnrollmentLinksApi>
 */
final class EnrollmentLinks extends Resource
{
    /** @param Model\EnrollmentLinkCreateParams|array<string, mixed> $params */
    public function create(Model\EnrollmentLinkCreateParams|array $params, ?string $idempotencyKey = null, ?string $correlationId = null): Model\EnrollmentLinkCreateResult
    {
        $body = Params::body(Model\EnrollmentLinkCreateParams::class, $params);
        return self::expect(Model\EnrollmentLinkCreateResult::class, $this->run($correlationId, fn () => $this->api->createEnrollmentLink($body), $idempotencyKey));
    }

    public function createTeamLink(string $subaccountId, ?string $idempotencyKey = null, ?string $correlationId = null): Model\TeamLink
    {
        $id = Params::id('subaccountId', $subaccountId);
        return self::expect(Model\TeamLink::class, $this->run($correlationId, fn () => $this->api->createTeamLink($id), $idempotencyKey));
    }

    public function get(string $linkId, ?string $correlationId = null): Model\EnrollmentLinkDetail
    {
        $id = Params::id('linkId', $linkId);
        return self::expect(Model\EnrollmentLinkDetail::class, $this->run($correlationId, fn () => $this->api->getEnrollmentLink($id)));
    }

    /** @return Page<Model\EnrollmentLink> */
    public function list(string $subaccountId, ?string $state = null, ?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        $id = Params::id('subaccountId', $subaccountId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listEnrollmentLinks($id, $state, $limit, $cursor)));
    }

    /** @return \Generator<int, Model\EnrollmentLink> */
    public function listAll(string $subaccountId, ?string $state = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list($subaccountId, $state, $limit, $cursor, $correlationId));
    }

    public function revoke(string $linkId, ?string $correlationId = null): Model\EnrollmentLink
    {
        $id = Params::id('linkId', $linkId);
        return self::expect(Model\EnrollmentLink::class, $this->run($correlationId, fn () => $this->api->revokeEnrollmentLink($id)));
    }
}
