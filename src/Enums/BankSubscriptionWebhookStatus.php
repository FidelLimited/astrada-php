<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The current status of the webhook configuration.
 * - `pending`: The webhook URL has been set but not yet confirmed by the provider.
 * - `confirmed`: The provider has acknowledged the webhook URL.
 * - `none`: No webhook URL has been configured.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankSubscriptionWebhookStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case NONE = 'none';
}
