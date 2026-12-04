<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * The predefined scenario to simulate.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum SimulationScenario: string
{
    case SIMPLE_PURCHASE = 'simple_purchase';
    case SPLIT_SHIPMENT = 'split_shipment';
    case TIP_ADJUSTMENT = 'tip_adjustment';
    case EXPIRED_AUTH = 'expired_auth';
    case REFUND = 'refund';
    case HOTEL_PREAUTH = 'hotel_preauth';
    case CAR_RENTAL = 'car_rental';
    case GAS_PUMP = 'gas_pump';
    case PARTIAL_CLEARING = 'partial_clearing';
    case RECURRING_SUBSCRIPTION = 'recurring_subscription';
    case FX_CONVERSION = 'fx_conversion';
    case AMEX_AUTH_BASELINE = 'amex_auth_baseline';
    case AMEX_AUTH_ADJUSTMENT = 'amex_auth_adjustment';
    case AMEX_AUTH_REVERSAL = 'amex_auth_reversal';
    case UBER_CANADA_REVERSAL = 'uber_canada_reversal';
    case UBER_NETHERLANDS_POSITIVE_ADVICE = 'uber_netherlands_positive_advice';
    case UBER_TURKEY_DUAL_AUTH = 'uber_turkey_dual_auth';
    case UBER_BRAZIL_CANCELLED = 'uber_brazil_cancelled';
    case UBER_KOREA_SETTLE_AT_AUTH = 'uber_korea_settle_at_auth';
    case UBER_TURKEY_FX_REVERSAL = 'uber_turkey_fx_reversal';
    case UBER_INDIA_FX_CLEARING = 'uber_india_fx_clearing';
}
