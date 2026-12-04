<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\NetworkBulkEnrollmentsApi;
use Astrada\Internal\Params;
use Astrada\Model;

/**
 * Network bulk enrollments: $client->networkBulkEnrollments. The create results are the shape
 * itself (check it with instanceof): the full object, or its summary when an open one already
 * existed (`alreadyOpen`).
 *
 * @extends Resource<NetworkBulkEnrollmentsApi>
 */
final class NetworkBulkEnrollments extends Resource
{
    /** @param Model\NetworkBulkEnrollmentCreateParams|array<string, mixed> $params */
    public function create(
        Model\NetworkBulkEnrollmentCreateParams|array $params,
        ?string $idempotencyKey = null,
        ?string $correlationId = null,
    ): Model\NetworkBulkEnrollment|Model\NetworkBulkEnrollmentSummary {
        $body = Params::body(Model\NetworkBulkEnrollmentCreateParams::class, $params);
        $result = $this->run($correlationId, fn () => $this->api->createNetworkBulkEnrollment($body), $idempotencyKey);
        return Variants::pick($result, 'alreadyOpen', Model\NetworkBulkEnrollmentSummary::class, Model\NetworkBulkEnrollment::class);
    }

    /** @param Model\NetworkBulkConfirmationCreateParams|array<string, mixed> $params */
    public function createConfirmation(
        Model\NetworkBulkConfirmationCreateParams|array $params,
        ?string $idempotencyKey = null,
        ?string $correlationId = null,
    ): Model\NetworkBulkConfirmation|Model\NetworkBulkConfirmationSummary {
        $body = Params::body(Model\NetworkBulkConfirmationCreateParams::class, $params);
        $result = $this->run($correlationId, fn () => $this->api->createNetworkBulkConfirmation($body), $idempotencyKey);
        return Variants::pick($result, 'alreadyOpen', Model\NetworkBulkConfirmationSummary::class, Model\NetworkBulkConfirmation::class);
    }

    public function get(string $networkBulkEnrollmentId, ?string $correlationId = null): Model\NetworkBulkEnrollment
    {
        $id = Params::id('networkBulkEnrollmentId', $networkBulkEnrollmentId);
        return self::expect(Model\NetworkBulkEnrollment::class, $this->run($correlationId, fn () => $this->api->getNetworkBulkEnrollment($id)));
    }

    public function getOpen(string $subaccountId, string $network, string $bin, ?string $correlationId = null): Model\NetworkBulkEnrollmentOpen
    {
        $id = Params::id('subaccountId', $subaccountId);
        $network = Params::text('network', $network);
        $bin = Params::text('bin', $bin);
        return self::expect(Model\NetworkBulkEnrollmentOpen::class, $this->run($correlationId, fn () => $this->api->getOpenNetworkBulkEnrollment($id, $network, $bin)));
    }
}
