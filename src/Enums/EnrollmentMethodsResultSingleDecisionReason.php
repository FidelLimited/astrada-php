<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Why single enrollment is refused. Present only when `allowed` is `false`. A control's refusal is named before `coverage`. Each control's reason stands for the refusal that control gives on `POST /card-subscriptions`, shown in parentheses. `bank-enrollment-required`: the subaccount's `enrollmentPolicy.bankEnrollment` is `amex-visa` and this Visa card is not classified as business (`card_subscription.subaccount_blocking_card_type` with `reasonCode` `card_subscription.bank_enrollment_required`). `card-type`: the subaccount's single-enrollment `blockedCardTypes` holds the card's type (`card_subscription.subaccount_blocking_card_type`). `funding-type`: its `blockedFundingCardTypes` holds the card's funding type (`card_subscription.subaccount_blocking_card_funding_type`). `issuer-country`: `enforceIssuerCountry` is on and the card's issuing country is unknown or not one of the subaccount's single-enrollment countries (`card_subscription.subaccount_blocking_card_country`). `network-rule`: a rule in the subaccount's `networkBlockedCards` matches the card (`card_subscription.network_blocking_card`). `coverage`: every control passes, but the card's own `singleEligible` is `false`, for example for any American Express card.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentMethodsResultSingleDecisionReason: string
{
    case BANK_ENROLLMENT_REQUIRED = 'bank-enrollment-required';
    case CARD_TYPE = 'card-type';
    case FUNDING_TYPE = 'funding-type';
    case ISSUER_COUNTRY = 'issuer-country';
    case NETWORK_RULE = 'network-rule';
    case COVERAGE = 'coverage';
}
