<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Where `network` came from. Always returned together with `network`.
 * - `request`: the `network` field of the request.
 * - `card`: the card's own network.
 * - `scenarioDefault`: the scenario's own default network, because the
 *   request had no `network` and the card's network could not be read:
 *   the access token lacks `cards:read`, the card is not found, the
 *   read fails, or the card's network is not one of the `network`
 *   values. The message times then follow the scenario's network,
 *   which may not be the card's.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum SimulationNetworkSource: string
{
    case REQUEST = 'request';
    case CARD = 'card';
    case SCENARIO_DEFAULT = 'scenarioDefault';
}
