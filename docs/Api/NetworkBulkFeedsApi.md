# Astrada\NetworkBulkFeedsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**createNetworkBulkFeed()**](NetworkBulkFeedsApi.md#createNetworkBulkFeed) | **POST** /network-bulk-feeds | Create network bulk feed |
| [**getNetworkBulkFeed()**](NetworkBulkFeedsApi.md#getNetworkBulkFeed) | **GET** /network-bulk-feeds/{networkBulkFeedId} | Retrieve a network bulk feed |
| [**listNetworkBulkFeeds()**](NetworkBulkFeedsApi.md#listNetworkBulkFeeds) | **GET** /network-bulk-feeds | List network bulk feed |
| [**updateNetworkBulkFeed()**](NetworkBulkFeedsApi.md#updateNetworkBulkFeed) | **PATCH** /network-bulk-feeds/{networkBulkFeedId} | Update a network bulk feed |


## `createNetworkBulkFeed()`

```php
createNetworkBulkFeed($networkBulkFeedCreateParams, $idempotencyKey): \Astrada\Model\NetworkBulkFeeds
```

Create network bulk feed

Registers a new feed for network bulk.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\NetworkBulkFeedsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$networkBulkFeedCreateParams = {"networkReference":"R123456","network":"AMEX","subaccountId":"24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c"}; // \Astrada\Model\NetworkBulkFeedCreateParams
$idempotencyKey = 9b2f6c1e-3d7a-4f0b-8e51-2a6d4c9f7e10; // string | Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request's status and body, with the `Idempotent-Replayed: true` header. That includes a `4xx` answer, such as a `400` for a bad field: fix the body and send it with a new key. A first request that ended in a `429` or a `5xx` is not stored, so a retry runs the create again.  The same key with a different body answers `422` with code `IDEMPOTENCY_KEY_REUSED`. A retry that arrives while the first request is still running answers `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT`; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this `409` can last up to 60 seconds, until that attempt's lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers `400` with code `IDEMPOTENCY_KEY_INVALID`. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers `503` without running; retry it with the same key.

try {
    $result = $apiInstance->createNetworkBulkFeed($networkBulkFeedCreateParams, $idempotencyKey);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling NetworkBulkFeedsApi->createNetworkBulkFeed: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **networkBulkFeedCreateParams** | [**\Astrada\Model\NetworkBulkFeedCreateParams**](../Model/NetworkBulkFeedCreateParams.md)|  | |
| **idempotencyKey** | **string**| Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request&#39;s status and body, with the &#x60;Idempotent-Replayed: true&#x60; header. That includes a &#x60;4xx&#x60; answer, such as a &#x60;400&#x60; for a bad field: fix the body and send it with a new key. A first request that ended in a &#x60;429&#x60; or a &#x60;5xx&#x60; is not stored, so a retry runs the create again.  The same key with a different body answers &#x60;422&#x60; with code &#x60;IDEMPOTENCY_KEY_REUSED&#x60;. A retry that arrives while the first request is still running answers &#x60;409&#x60; with code &#x60;IDEMPOTENCY_KEY_IN_FLIGHT&#x60;; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this &#x60;409&#x60; can last up to 60 seconds, until that attempt&#39;s lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers &#x60;400&#x60; with code &#x60;IDEMPOTENCY_KEY_INVALID&#x60;. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers &#x60;503&#x60; without running; retry it with the same key. | [optional] |

### Return type

[**\Astrada\Model\NetworkBulkFeeds**](../Model/NetworkBulkFeeds.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getNetworkBulkFeed()`

```php
getNetworkBulkFeed($networkBulkFeedId): \Astrada\Model\NetworkBulkFeeds
```

Retrieve a network bulk feed

Returns detailed information about a specific network bulk feed by its identifier.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\NetworkBulkFeedsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$networkBulkFeedId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string

try {
    $result = $apiInstance->getNetworkBulkFeed($networkBulkFeedId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling NetworkBulkFeedsApi->getNetworkBulkFeed: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **networkBulkFeedId** | **string**|  | |

### Return type

[**\Astrada\Model\NetworkBulkFeeds**](../Model/NetworkBulkFeeds.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listNetworkBulkFeeds()`

```php
listNetworkBulkFeeds($networkReference, $subaccountId, $limit, $offset): \Astrada\Model\NetworkBulkFeedList
```

List network bulk feed

Returns all network bulk feeds under the account.  By default, `GET /network-bulk-feeds` returns network bulk feeds ordered by the latest `createdAt`.  This endpoint supports [offset-based pagination](https://docs.astrada.co/reference/pagination).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\NetworkBulkFeedsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$networkReference = G1234567; // string | Filters the returned feeds to an exact match on the feed's network reference. The network reference format depends on the card network (see the schema below).
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$limit = 50; // int | Maximum number of items to return
$offset = 20; // int | The offset to use for pagination. Identifies the position of the first item returned in the collection

try {
    $result = $apiInstance->listNetworkBulkFeeds($networkReference, $subaccountId, $limit, $offset);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling NetworkBulkFeedsApi->listNetworkBulkFeeds: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **networkReference** | **string**| Filters the returned feeds to an exact match on the feed&#39;s network reference. The network reference format depends on the card network (see the schema below). | [optional] |
| **subaccountId** | **string**|  | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 50] |
| **offset** | **int**| The offset to use for pagination. Identifies the position of the first item returned in the collection | [optional] [default to 0] |

### Return type

[**\Astrada\Model\NetworkBulkFeedList**](../Model/NetworkBulkFeedList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateNetworkBulkFeed()`

```php
updateNetworkBulkFeed($networkBulkFeedId, $networkBulkFeedUpdateParams): \Astrada\Model\NetworkBulkFeeds
```

Update a network bulk feed

Updates a network bulk feed. Supports setting `transactionStartDate` (currently for `SMARTDATA` feeds only; other feed types are rejected with a 422) and `expectedCardCount`. At least one field must be provided; `transactionStartDate` cannot be unset (`null` is rejected).  Setting `transactionStartDate` widens the feed's ingestion window: transactions posted on or after the date are ingested for the feed's deliveries, replacing the default 15-day window.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\NetworkBulkFeedsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$networkBulkFeedId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string
$networkBulkFeedUpdateParams = {"transactionStartDate":"2026-07-01"}; // \Astrada\Model\NetworkBulkFeedUpdateParams

try {
    $result = $apiInstance->updateNetworkBulkFeed($networkBulkFeedId, $networkBulkFeedUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling NetworkBulkFeedsApi->updateNetworkBulkFeed: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **networkBulkFeedId** | **string**|  | |
| **networkBulkFeedUpdateParams** | [**\Astrada\Model\NetworkBulkFeedUpdateParams**](../Model/NetworkBulkFeedUpdateParams.md)|  | |

### Return type

[**\Astrada\Model\NetworkBulkFeeds**](../Model/NetworkBulkFeeds.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
