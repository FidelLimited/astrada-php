<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Sandbox only. Selects how card numbers arrive for this feed:
 * `encrypted` (raw PAN) or `tokenized` (Amex network token /
 * `tokenizedId`). Only valid for `type: GL` (AMEX) feeds.
 * Requests containing this field outside the sandbox
 * environment, or for any non-GL feed type, are rejected with
 * a 400. When omitted, the feed defaults to `encrypted`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum PanFormat: string
{
    case ENCRYPTED = 'encrypted';
    case TOKENIZED = 'tokenized';
}
