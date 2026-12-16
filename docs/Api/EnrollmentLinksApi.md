# Astrada\EnrollmentLinksApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**createEnrollmentLink()**](EnrollmentLinksApi.md#createEnrollmentLink) | **POST** /enrollment-links | Create enrollment link |
| [**createTeamLink()**](EnrollmentLinksApi.md#createTeamLink) | **POST** /subaccounts/{subaccountId}/team-link | Create team link |
| [**getEnrollmentLink()**](EnrollmentLinksApi.md#getEnrollmentLink) | **GET** /enrollment-links/{linkId} | Retrieve enrollment link |
| [**listEnrollmentLinks()**](EnrollmentLinksApi.md#listEnrollmentLinks) | **GET** /enrollment-links | List enrollment links |
| [**revokeEnrollmentLink()**](EnrollmentLinksApi.md#revokeEnrollmentLink) | **POST** /enrollment-links/{linkId}/revoke | Revoke enrollment link |


## `createEnrollmentLink()`

```php
createEnrollmentLink($enrollmentLinkCreateParams, $idempotencyKey): \Astrada\Model\EnrollmentLinkCreateResult
```

Create enrollment link

Creates an enrollment link for one of your subaccounts. The link opens a page on Astrada's SDK host where the person who has it enrolls their own cards into that subaccount or, on a `bank-setup` or `card-and-bank` link, connects the company's bank to it.  - A personal link (`kind: cardholder`) is for one employee. It allows up to 5 session   starts and is used up by the first session that completes something. - A team link (`kind: team`) is for sharing. Each session start counts as a use, up to   `maxUses`. - A bank setup link (`startingPoint: bank-setup`) is a personal link for an admin of the   company. It lasts 3 days unless you set `expiresInHours`. - A card and bank link (`startingPoint: card-and-bank`) is the same for a company card and   the bank that issued it.  The response's `url` carries the link's secret after `#`. This response is the only one that returns it, and it is sent with `Cache-Control: no-store`. Astrada stores only a hash of the secret. In sandbox the `url` starts with `https://sdk.sandbox.astrada.co/unified/v2/enroll.html#`.  Requires `subaccounts:write`.  Refusals carry a `code`:  - `404` `SUBACCOUNT_NOT_FOUND`: `subaccountId` is not one of your subaccounts. - `409` `ENROLLMENT_LINKS_NOT_ENABLED`: enrollment links are not enabled for your   account. - `409` `CARD_ENROLLMENT_OFF`: a `card` or `card-and-bank` link, and card enrollment is off   for the subaccount (its `enrollmentPolicy.cardEnrollment` is `false`), so the link could   not enroll a card. - `409` `BANK_ENROLLMENT_OFF`: a `bank-setup` or `card-and-bank` link, and the subaccount's   `enrollmentPolicy.bankEnrollment` is not `on`, so the link could not connect a bank. Both checks run before the daily limit is counted, so a refused request does   not use it up. - `400` `LINK_NAME_NOT_ALLOWED`: `organizationName` or `platformName` is a   well-known brand name, such as a card network or a large bank, matched ignoring case,   accents and punctuation. Astrada and Plaid are also refused inside a longer name. - `400` `BANK_COUNTRY_NOT_AVAILABLE`: a `bank-setup` link, and Astrada cannot connect   banks in its country for this subaccount. Or a `card-and-bank` link, and the subaccount's   bank provider connects no banks in any country for this subaccount.   A refused request does not count toward the   daily limit. - `429` `RATE_LIMITED`: your account has created 2,000 links today (UTC), team links   made with `POST /subaccounts/{subaccountId}/team-link` included.  A link made before that enrollment was turned off starts no session while it stays off: `POST /enrollment-link-sessions/preview` and `POST /enrollment-link-sessions` answer the same `409`, and no start is counted.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$enrollmentLinkCreateParams = {"subaccountId":"6f1c2a3b-4d5e-4f60-8a7b-9c0d1e2f3a4b","kind":"cardholder","customerReferenceId":"2b7e9d14-5c3a-4f8e-9b21-0d6c4a8e7f35","platformName":"Ledgerly","organizationName":"Vertex Industries","returnUrl":"https://app.ledgerly.example/cards"}; // \Astrada\Model\EnrollmentLinkCreateParams
$idempotencyKey = 9b2f6c1e-3d7a-4f0b-8e51-2a6d4c9f7e10; // string | Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request's status and body, with the `Idempotent-Replayed: true` header. That includes a `4xx` answer, such as a `400` for a bad field: fix the body and send it with a new key. A first request that ended in a `429` or a `5xx` is not stored, so a retry runs the create again.  The same key with a different body answers `422` with code `IDEMPOTENCY_KEY_REUSED`. A retry that arrives while the first request is still running answers `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT`; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this `409` can last up to 60 seconds, until that attempt's lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers `400` with code `IDEMPOTENCY_KEY_INVALID`. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers `503` without running; retry it with the same key.

try {
    $result = $apiInstance->createEnrollmentLink($enrollmentLinkCreateParams, $idempotencyKey);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentLinksApi->createEnrollmentLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **enrollmentLinkCreateParams** | [**\Astrada\Model\EnrollmentLinkCreateParams**](../Model/EnrollmentLinkCreateParams.md)|  | |
| **idempotencyKey** | **string**| Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request&#39;s status and body, with the &#x60;Idempotent-Replayed: true&#x60; header. That includes a &#x60;4xx&#x60; answer, such as a &#x60;400&#x60; for a bad field: fix the body and send it with a new key. A first request that ended in a &#x60;429&#x60; or a &#x60;5xx&#x60; is not stored, so a retry runs the create again.  The same key with a different body answers &#x60;422&#x60; with code &#x60;IDEMPOTENCY_KEY_REUSED&#x60;. A retry that arrives while the first request is still running answers &#x60;409&#x60; with code &#x60;IDEMPOTENCY_KEY_IN_FLIGHT&#x60;; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this &#x60;409&#x60; can last up to 60 seconds, until that attempt&#39;s lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers &#x60;400&#x60; with code &#x60;IDEMPOTENCY_KEY_INVALID&#x60;. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers &#x60;503&#x60; without running; retry it with the same key. | [optional] |

### Return type

[**\Astrada\Model\EnrollmentLinkCreateResult**](../Model/EnrollmentLinkCreateResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `createTeamLink()`

```php
createTeamLink($subaccountId, $idempotencyKey): \Astrada\Model\TeamLink
```

Create team link

Creates a team link for the subaccount: the route for the SDK's \"Invite your team\" ending, which calls it with the SDK token's `card-subscriptions:create`. A token with `card-subscriptions:write` or `subaccounts:write` may call it too. No body.  `_links.team-link` on `GET /subaccounts/{subaccountId}` points here when the route is available to the caller.  The link has the team defaults: it expires after 14 days and allows 50 session starts. The response holds only what the SDK screen shows, and is sent with `Cache-Control: no-store`. Every call makes a new link. A new link does not revoke an older one: each link ends at its own expiry, when its session starts are used up, or when it is revoked. Revoke a link you no longer want shared with `POST /enrollment-links/{linkId}/revoke`.  Refusals carry a `code`:  - `403` `LINK_SESSION_FORBIDDEN`: the token is an enrollment link session's. It holds   `card-subscriptions:write` too, but cannot make links. - `404` `SUBACCOUNT_NOT_FOUND`: the subaccount is not one of your account's. - `409` `ENROLLMENT_LINKS_NOT_ENABLED`: enrollment links are not enabled for your   account. - `409` `CARD_ENROLLMENT_OFF`: card enrollment is off for the subaccount (its   `enrollmentPolicy.cardEnrollment` is `false`). The hosted page offers card enrollment   only, so a link would have nothing to enroll. This check runs before the daily limits   are counted, so a refused request does not use them up. - `429` `RATE_LIMITED`: 20 links were made here for the subaccount today (UTC), or your   account has created 2,000 links today.  A link made before card enrollment was turned off starts no session while card enrollment stays off: `POST /enrollment-link-sessions/preview` and `POST /enrollment-link-sessions` answer `409` `CARD_ENROLLMENT_OFF`, and no start is counted.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$idempotencyKey = 9b2f6c1e-3d7a-4f0b-8e51-2a6d4c9f7e10; // string | Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request's status and body, with the `Idempotent-Replayed: true` header. That includes a `4xx` answer, such as a `400` for a bad field: fix the body and send it with a new key. A first request that ended in a `429` or a `5xx` is not stored, so a retry runs the create again.  The same key with a different body answers `422` with code `IDEMPOTENCY_KEY_REUSED`. A retry that arrives while the first request is still running answers `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT`; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this `409` can last up to 60 seconds, until that attempt's lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers `400` with code `IDEMPOTENCY_KEY_INVALID`. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers `503` without running; retry it with the same key.

try {
    $result = $apiInstance->createTeamLink($subaccountId, $idempotencyKey);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentLinksApi->createTeamLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **idempotencyKey** | **string**| Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request&#39;s status and body, with the &#x60;Idempotent-Replayed: true&#x60; header. That includes a &#x60;4xx&#x60; answer, such as a &#x60;400&#x60; for a bad field: fix the body and send it with a new key. A first request that ended in a &#x60;429&#x60; or a &#x60;5xx&#x60; is not stored, so a retry runs the create again.  The same key with a different body answers &#x60;422&#x60; with code &#x60;IDEMPOTENCY_KEY_REUSED&#x60;. A retry that arrives while the first request is still running answers &#x60;409&#x60; with code &#x60;IDEMPOTENCY_KEY_IN_FLIGHT&#x60;; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this &#x60;409&#x60; can last up to 60 seconds, until that attempt&#39;s lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers &#x60;400&#x60; with code &#x60;IDEMPOTENCY_KEY_INVALID&#x60;. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers &#x60;503&#x60; without running; retry it with the same key. | [optional] |

### Return type

[**\Astrada\Model\TeamLink**](../Model/TeamLink.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getEnrollmentLink()`

```php
getEnrollmentLink($linkId): \Astrada\Model\EnrollmentLinkDetail
```

Retrieve enrollment link

Returns one of your enrollment links with its sessions, oldest first, without its `url`. With the `cardsubscription` and bank linking webhooks, this is how you see what happened on the hosted page.  Each session's `outcome` holds the ids the hosted page reported. Nothing checks them against the card or bank APIs: the `cardsubscription` webhooks are the source of truth for the cards, and the bank linking webhooks for the bank.  Requires `subaccounts:write`. A link that is not one of yours answers `404` with `code` `ENROLLMENT_LINK_NOT_FOUND`. A link and its sessions are kept for 90 days after `expiresAt`, then answer `404`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$linkId = 1d0a6c52-8f3e-4b7a-9c21-5e4d3b2a1f09; // string | The enrollment link's identifier, the `id` returned when the link was created.

try {
    $result = $apiInstance->getEnrollmentLink($linkId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentLinksApi->getEnrollmentLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **linkId** | **string**| The enrollment link&#39;s identifier, the &#x60;id&#x60; returned when the link was created. | |

### Return type

[**\Astrada\Model\EnrollmentLinkDetail**](../Model/EnrollmentLinkDetail.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listEnrollmentLinks()`

```php
listEnrollmentLinks($subaccountId, $state, $limit, $cursor): \Astrada\Model\EnrollmentLinkList
```

List enrollment links

Lists the enrollment links of one of your subaccounts, newest first, without their `url`.  A page holds at most `limit` links and can hold fewer, even none, while more remain. Keep following `_links.next` until a response has no `_links.next`. Use its `href` as it is: it keeps your `subaccountId`, `state` and `limit`.  A subaccount that has no links, or that is not one of yours, gives an empty list.  Requires `subaccounts:write`, so link details such as references and counts never reach a browser SDK token.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 6f1c2a3b-4d5e-4f60-8a7b-9c0d1e2f3a4b; // string | The subaccount whose links to list.
$state = active; // string | Only links in this state. `active` and `expired` are told apart by `expiresAt`.
$limit = 50; // int | The most links a page holds.
$cursor = 'cursor_example'; // string | Where the page starts, as set in `_links.next`. A cursor from another subaccount's listing, or one that does not decode, answers `400` `INVALID_CURSOR`.

try {
    $result = $apiInstance->listEnrollmentLinks($subaccountId, $state, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentLinksApi->listEnrollmentLinks: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**| The subaccount whose links to list. | |
| **state** | **string**| Only links in this state. &#x60;active&#x60; and &#x60;expired&#x60; are told apart by &#x60;expiresAt&#x60;. | [optional] |
| **limit** | **int**| The most links a page holds. | [optional] [default to 50] |
| **cursor** | **string**| Where the page starts, as set in &#x60;_links.next&#x60;. A cursor from another subaccount&#39;s listing, or one that does not decode, answers &#x60;400&#x60; &#x60;INVALID_CURSOR&#x60;. | [optional] |

### Return type

[**\Astrada\Model\EnrollmentLinkList**](../Model/EnrollmentLinkList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `revokeEnrollmentLink()`

```php
revokeEnrollmentLink($linkId): \Astrada\Model\EnrollmentLink
```

Revoke enrollment link

Revokes one of your enrollment links. No body. An active link, an expired one included, becomes `revoked`: no session starts from it again, and its open sessions fail their next token refresh, so their access ends within one access token lifetime (at most 300 seconds). A link that is already used or revoked is returned as it is.  Requires `subaccounts:write`. A link that is not one of yours answers `404` with `code` `ENROLLMENT_LINK_NOT_FOUND`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$linkId = 1d0a6c52-8f3e-4b7a-9c21-5e4d3b2a1f09; // string | The enrollment link's identifier, the `id` returned when the link was created.

try {
    $result = $apiInstance->revokeEnrollmentLink($linkId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentLinksApi->revokeEnrollmentLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **linkId** | **string**| The enrollment link&#39;s identifier, the &#x60;id&#x60; returned when the link was created. | |

### Return type

[**\Astrada\Model\EnrollmentLink**](../Model/EnrollmentLink.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
