<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\BinLookupApi;
use Astrada\Internal\Params;
use Astrada\Model;

/**
 * BIN lookup: $client->binLookup.
 *
 * @extends Resource<BinLookupApi>
 */
final class BinLookup extends Resource
{
    public function lookup(string $bin, ?string $correlationId = null): Model\BinLookup
    {
        $bin = Params::text('bin', $bin);
        return self::expect(Model\BinLookup::class, $this->run($correlationId, fn () => $this->api->lookupBin($bin)));
    }
}
