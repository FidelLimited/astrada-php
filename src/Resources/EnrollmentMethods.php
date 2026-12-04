<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\EnrollmentMethodsApi;
use Astrada\Internal\Params;
use Astrada\Model;

/**
 * Enrollment methods: $client->enrollmentMethods.
 *
 * @extends Resource<EnrollmentMethodsApi>
 */
final class EnrollmentMethods extends Resource
{
    /** @param Model\EnrollmentMethodsParams|array<string, mixed> $params */
    public function get(Model\EnrollmentMethodsParams|array $params, ?string $correlationId = null): Model\EnrollmentMethodsResult
    {
        $body = Params::body(Model\EnrollmentMethodsParams::class, $params);
        return self::expect(Model\EnrollmentMethodsResult::class, $this->run($correlationId, fn () => $this->api->getEnrollmentMethods($body)));
    }
}
