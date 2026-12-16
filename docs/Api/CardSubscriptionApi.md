# Astrada\CardSubscriptionApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getCardSubscription()**](CardSubscriptionApi.md#getCardSubscription) | **GET** /card-subscriptions/{subscriptionId} | Retrieve card subscription |
| [**listCardSubscriptions()**](CardSubscriptionApi.md#listCardSubscriptions) | **GET** /card-subscriptions | List card subscriptions |
| [**updateCardSubscription()**](CardSubscriptionApi.md#updateCardSubscription) | **PATCH** /card-subscriptions/{subscriptionId} | Update card subscription |


## `getCardSubscription()`

```php
getCardSubscription($subscriptionId, $expand): \Astrada\Model\CardSubscription
```

Retrieve card subscription

Returns detailed information about a specific card subscription by its identifier, including its data-sharing state.  Add `expand=card,cardholder` to embed the card and cardholder under `_embedded` in the same response instead of fetching them separately. Each embedded resource is the exact body its own endpoint serves and requires that endpoint's scope (`cards:read` for `card`, `cardholder:read` for `cardholder`).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardSubscriptionApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subscriptionId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string
$expand = ["card","cardholder"]; // string[] | Comma-separated list of related resources to embed on each card subscription under `_embedded`, so one call returns the subscription together with its card and cardholder instead of a `GET /cards/{cardId}` and a `GET /cards/{cardId}/cardholder` per item.  - `card` embeds the card exactly as `GET /cards/{cardId}` serves it and requires the `cards:read` scope. - `cardholder` embeds the cardholder exactly as `GET /cards/{cardId}/cardholder` serves it and requires the   `cardholder:read` scope.  A request naming a resource its credentials cannot read is refused with `403`. When a related resource does not exist (for example a card without cardholder data), its key is absent from `_embedded`; `_links` are unchanged.  Send one comma-separated value (`expand=card,cardholder`). A repeated `expand` key, an empty value or an unknown value is refused with `400`.

try {
    $result = $apiInstance->getCardSubscription($subscriptionId, $expand);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardSubscriptionApi->getCardSubscription: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subscriptionId** | **string**|  | |
| **expand** | [**string[]**](../Model/string.md)| Comma-separated list of related resources to embed on each card subscription under &#x60;_embedded&#x60;, so one call returns the subscription together with its card and cardholder instead of a &#x60;GET /cards/{cardId}&#x60; and a &#x60;GET /cards/{cardId}/cardholder&#x60; per item.  - &#x60;card&#x60; embeds the card exactly as &#x60;GET /cards/{cardId}&#x60; serves it and requires the &#x60;cards:read&#x60; scope. - &#x60;cardholder&#x60; embeds the cardholder exactly as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it and requires the   &#x60;cardholder:read&#x60; scope.  A request naming a resource its credentials cannot read is refused with &#x60;403&#x60;. When a related resource does not exist (for example a card without cardholder data), its key is absent from &#x60;_embedded&#x60;; &#x60;_links&#x60; are unchanged.  Send one comma-separated value (&#x60;expand&#x3D;card,cardholder&#x60;). A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |

### Return type

[**\Astrada\Model\CardSubscription**](../Model/CardSubscription.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listCardSubscriptions()`

```php
listCardSubscriptions($subaccountId, $cardId, $bankAccountId, $state, $networkBulkFeedId, $companyId, $legalEntityId, $legalEntityName, $limit, $offset, $expand): \Astrada\Model\CardSubscriptionList
```

List card subscriptions

Returns all card subscriptions under the account, ordered by `createdAt` descending (most recently created first).  The `subaccountId`, `cardId`, `bankAccountId`, `state`, `networkBulkFeedId`, `companyId`, `legalEntityId` and `legalEntityName` filters are independent and combine additively; supplying more than one narrows the result set to subscriptions matching **all** of them.  `companyId`, `legalEntityId` and `legalEntityName` filter on the card's cardholder as it is now: `corporate.id`, `corporate.legalEntity.id` and `corporate.legalEntity.name` (see the [Glossary](https://docs.astrada.co/docs/glossary)). Each is an exact match; `legalEntityName` is case-sensitive, and each of `legalEntityId` and `legalEntityName` never matches a cardholder whose legal entity lacks that field, so copy it from the cardholder (`expand=cardholder` shows each cardholder's company and legal entity in the same response). For example, this returns the active subscriptions of one legal entity on one feed:  `GET /card-subscriptions?networkBulkFeedId=<feed>&legalEntityId=<id>&state=active`  These three filters read cardholder data, so they need the `cardholder:read` scope, like `expand=cardholder`. Without it the request returns `403`.  Filtering by `state` accepts the states a card subscription reports in its response payload, except the short-lived `creating` and `deactivating`:  - `pending`: enrolled from a network roster while the card is still inactive at the network. The subscription is fully enrolled and billable, but has not yet transacted. - `active`: also returns subscriptions still completing activation, which already report their own `state` as `active`. - `deactivated`, `expired`, `reqSCA`, `failed-to-create`: matched exactly.  This endpoint supports [offset-based pagination](https://docs.astrada.co/reference/pagination). Pagination links preserve any filters applied to the original request.  Use `expand` to embed each subscription's card and cardholder in the same response (`?expand=card,cardholder`) instead of calling `GET /cards/{cardId}` and `GET /cards/{cardId}/cardholder` per item. Each embedded resource appears under the item's `_embedded` with the exact body its own endpoint serves, and requires that endpoint's scope (`cards:read` for `card`, `cardholder:read` for `cardholder`). Pagination links preserve `expand` like any other parameter.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardSubscriptionApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$bankAccountId = 2b9c1e77-5a3d-4c8b-9f21-6d0e4a7b8c90; // string | Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions).
$state = active; // string
$networkBulkFeedId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$companyId = 10021528; // string | Only subscriptions whose card's cardholder currently has this company ID (`corporate.id`), not the value it had when the subscription was created. Exact match. Requires the `cardholder:read` scope.
$legalEntityId = 1000001; // string | Only subscriptions whose card's cardholder currently belongs to this legal entity (`corporate.legalEntity.id`), not the one it belonged to when the subscription was created. Exact match. A cardholder whose legal entity has no id never matches this filter; filter by `legalEntityName` instead. Requires the `cardholder:read` scope.
$legalEntityName = Astrada Life; // string | Only subscriptions whose card's cardholder currently belongs to a legal entity with this name (`corporate.legalEntity.name`), not the one it belonged to when the subscription was created. Exact, case-sensitive match. A cardholder whose legal entity has no name never matches this filter; filter by `legalEntityId` instead. URL-encode the value: a space is `%20` (or `+`), for example `legalEntityName=Astrada%20Life`. Requires the `cardholder:read` scope.
$limit = 50; // int | Maximum number of items to return
$offset = 20; // int | The offset to use for pagination. Identifies the position of the first item returned in the collection
$expand = ["card","cardholder"]; // string[] | Comma-separated list of related resources to embed on each card subscription under `_embedded`, so one call returns the subscription together with its card and cardholder instead of a `GET /cards/{cardId}` and a `GET /cards/{cardId}/cardholder` per item.  - `card` embeds the card exactly as `GET /cards/{cardId}` serves it and requires the `cards:read` scope. - `cardholder` embeds the cardholder exactly as `GET /cards/{cardId}/cardholder` serves it and requires the   `cardholder:read` scope.  A request naming a resource its credentials cannot read is refused with `403`. When a related resource does not exist (for example a card without cardholder data), its key is absent from `_embedded`; `_links` are unchanged.  Send one comma-separated value (`expand=card,cardholder`). A repeated `expand` key, an empty value or an unknown value is refused with `400`.

try {
    $result = $apiInstance->listCardSubscriptions($subaccountId, $cardId, $bankAccountId, $state, $networkBulkFeedId, $companyId, $legalEntityId, $legalEntityName, $limit, $offset, $expand);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardSubscriptionApi->listCardSubscriptions: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | [optional] |
| **cardId** | **string**|  | [optional] |
| **bankAccountId** | **string**| Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions). | [optional] |
| **state** | **string**|  | [optional] |
| **networkBulkFeedId** | **string**|  | [optional] |
| **companyId** | **string**| Only subscriptions whose card&#39;s cardholder currently has this company ID (&#x60;corporate.id&#x60;), not the value it had when the subscription was created. Exact match. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **legalEntityId** | **string**| Only subscriptions whose card&#39;s cardholder currently belongs to this legal entity (&#x60;corporate.legalEntity.id&#x60;), not the one it belonged to when the subscription was created. Exact match. A cardholder whose legal entity has no id never matches this filter; filter by &#x60;legalEntityName&#x60; instead. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **legalEntityName** | **string**| Only subscriptions whose card&#39;s cardholder currently belongs to a legal entity with this name (&#x60;corporate.legalEntity.name&#x60;), not the one it belonged to when the subscription was created. Exact, case-sensitive match. A cardholder whose legal entity has no name never matches this filter; filter by &#x60;legalEntityId&#x60; instead. URL-encode the value: a space is &#x60;%20&#x60; (or &#x60;+&#x60;), for example &#x60;legalEntityName&#x3D;Astrada%20Life&#x60;. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 50] |
| **offset** | **int**| The offset to use for pagination. Identifies the position of the first item returned in the collection | [optional] [default to 0] |
| **expand** | [**string[]**](../Model/string.md)| Comma-separated list of related resources to embed on each card subscription under &#x60;_embedded&#x60;, so one call returns the subscription together with its card and cardholder instead of a &#x60;GET /cards/{cardId}&#x60; and a &#x60;GET /cards/{cardId}/cardholder&#x60; per item.  - &#x60;card&#x60; embeds the card exactly as &#x60;GET /cards/{cardId}&#x60; serves it and requires the &#x60;cards:read&#x60; scope. - &#x60;cardholder&#x60; embeds the cardholder exactly as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it and requires the   &#x60;cardholder:read&#x60; scope.  A request naming a resource its credentials cannot read is refused with &#x60;403&#x60;. When a related resource does not exist (for example a card without cardholder data), its key is absent from &#x60;_embedded&#x60;; &#x60;_links&#x60; are unchanged.  Send one comma-separated value (&#x60;expand&#x3D;card,cardholder&#x60;). A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |

### Return type

[**\Astrada\Model\CardSubscriptionList**](../Model/CardSubscriptionList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateCardSubscription()`

```php
updateCardSubscription($subscriptionId, $cardSubscriptionUpdateParams): \Astrada\Model\CardSubscription
```

Update card subscription

Updates an existing card subscription, allowing changes to its data-sharing state. Subscriptions that were enrolled in bulk, and where `enrollmentType = 'network-bulk'` cannot be updated.  **Note:** setting a card subscription to a `deactivated` state is a final action that cannot be undone.  If the card also has a linked bank account, deactivating it stops that bank account's feed for the card too; to stop only the card network data, ask your Astrada contact.  Call it from your backend with your API client: it needs `card-subscriptions:write`. An SDK client that holds `card-subscriptions:create` instead gets a `403`.  When deactivating, you can send an optional `deactivationReason` to record why the card was deactivated.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardSubscriptionApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subscriptionId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string
$cardSubscriptionUpdateParams = {"state":"deactivated","deactivationReason":"cardholder_offboarded"}; // \Astrada\Model\CardSubscriptionUpdateParams

try {
    $result = $apiInstance->updateCardSubscription($subscriptionId, $cardSubscriptionUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardSubscriptionApi->updateCardSubscription: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subscriptionId** | **string**|  | |
| **cardSubscriptionUpdateParams** | [**\Astrada\Model\CardSubscriptionUpdateParams**](../Model/CardSubscriptionUpdateParams.md)|  | |

### Return type

[**\Astrada\Model\CardSubscription**](../Model/CardSubscription.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
