<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Whether the unified SDK offers bank linking. In SDK v2 the bank link is a route after the card number, not a separate tile: `on` offers it for every network that can link a bank (SDK v1 shows a chooser tile instead); `amex-only` keeps it reachable only via the American Express card number; `amex-visa` is the American Express route plus a Visa rule: a Visa card enrolls through `POST /card-subscriptions` only when it is classified as business, and the SDK sends every other Visa card to the bank route, except a debit or prepaid one (a temporary mode for programs whose Visa approval is pending: expect it to be retired once approval lands; do not build long-lived integrations on it); `off` disables it (American Express cards then can't enroll unless a bulk program qualifies).
 *
 * Before setting `amex-visa`, confirm with your Astrada contact that the
 * SDK release supporting it is live: older SDK bundles treat unknown rail
 * values as `off`, which disables bank linking entirely, the existing
 * American Express pivot included.
 *
 * Astrada can lock the account's `bankEnrollment`: the subaccount's
 * `enrollmentPolicy` then returns `bankEnrollmentLocked: true`. While it is
 * locked, the account's value applies. The value you set here is kept, and
 * has no effect until the lock is removed.
 *
 * An `amex-visa` set on the account applies to every subaccount in the same way, without a lock: the subaccount's `enrollmentPolicy` returns `amex-visa` whatever value you set here. The value you set is kept, and has no effect while the account's value is `amex-visa`.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum EnrollmentPolicyBankEnrollment: string
{
    case OFF = 'off';
    case AMEX_ONLY = 'amex-only';
    case AMEX_VISA = 'amex-visa';
    case ON = 'on';
}
