<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * `off` records nothing, `log` records without refusing, `enforce` refuses a missing or
 * failing consent. What each mode answers: [When consent is required](https://docs.astrada.co/docs/direct-api-card-enrollment-integration#when-consent-is-required).
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum ConsentPolicyMode: string
{
    case OFF = 'off';
    case LOG = 'log';
    case ENFORCE = 'enforce';
}
