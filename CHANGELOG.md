# Changelog

## 0.4.1 (2026-12-16)

- fix(auth): samples list card-subscriptions:create only

## 0.4.0 (2026-12-16)

- feat(links): `returnUrl` on an enrollment link gives the hosted page's last screen a button back to your app
- feat(links): `startingPoint` on an enrollment link: `bank-setup` connects a company's bank, `card-and-bank` connects a card and then its bank
- feat(links): the enums `EnrollmentLinkConflictCode` and `EnrollmentLinkCreateValidationProblemCode` have new cases, so a `match` over one of them needs a `default`
- docs(auth): an SDK client enrolls cards with `card-subscriptions:create`, which can't deactivate a card or change a bank account
- docs(banking): `PATCH /bank-accounts/{bankAccountId}` needs `card-subscriptions:write` as well as `banking:write`

## 0.3.7 (2026-12-16)

- Maintenance release.

## 0.3.6 (2026-12-11)

- fix(retry): add up to 25% jitter on top of Retry-After

## 0.3.5 (2026-12-11)

- Maintenance release.

## 0.3.4 (2026-12-11)

- Maintenance release.

## 0.3.3 (2026-12-10)

- Maintenance release.

## 0.3.2 (2026-12-10)

- fix: update SDK from api-spec 0880735b67bc

## 0.3.1 (2026-12-10)

- fix: tell offset-less message times apart and read bare-path links

## 0.3.0 (2026-12-08)

- feat: read message ids, messages and expanded resources simply

## 0.2.1 (2026-12-08)

- Maintenance release.

## 0.2.0 (2026-12-06)

- feat: type every webhook event's payload

## 0.1.5 (2026-12-06)

- fix: let bankAccounts->update take one variant's fields as an array

## 0.1.4 (2026-12-06)

- fix: read data without regular expressions

## 0.1.3 (2026-12-06)

- Maintenance release.

## 0.1.2 (2026-12-06)

- Maintenance release.

## 0.1.1 (2026-12-04)

- fix: use the api's lower-case type in the simulation sample

## 0.1.0 (2026-12-04)

- First version of the PHP SDK: the card APIs, the Banking API and the sandbox simulations from one
  client, with sign-in and token caching, retries, idempotency keys on creates, typed errors and
  webhook verification.
