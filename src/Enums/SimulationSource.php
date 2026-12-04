<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Optional ingestion-source tag applied to every message the
 * scenario emits, so simulated activity can be attributed to a
 * given network feed. When omitted, defaults to the scenario's own
 * source if it sets one (the `amex_auth_*` scenarios default to
 * `amexrta`), else `tns`, or `amexgl` when the resolved network is
 * AMEX.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum SimulationSource: string
{
    case AMEXGL = 'amexgl';
    case AMEXRTA = 'amexrta';
    case SMARTDATA = 'smartdata';
    case TNS = 'tns';
    case VBDS = 'vbds';
    case VCF = 'vcf';
    case VOP = 'vop';
}
