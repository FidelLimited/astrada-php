# Astrada\Sandbox\NetworkBulkFeedsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**deleteNetworkBulkFeed()**](NetworkBulkFeedsApi.md#deleteNetworkBulkFeed) | **DELETE** /network-bulk-feeds/{networkBulkFeedId} | Delete network bulk feed (sandbox only) |


## `deleteNetworkBulkFeed()`

```php
deleteNetworkBulkFeed($networkBulkFeedId)
```

Delete network bulk feed (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`), for clearing test data between runs. Production has no delete call.  Deletes a network bulk feed and the data it owns, and cannot be undone. The feed stops first, then every card subscription enrolled through it is removed, along with the cards, cardholders, stored tokens and transactions that only those subscriptions used.  The call returns when the delete has finished: `204` when it is done, `502` when a step failed. Retrying a failed delete is always safe: completed steps are skipped on replay.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\NetworkBulkFeedsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$networkBulkFeedId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string

try {
    $apiInstance->deleteNetworkBulkFeed($networkBulkFeedId);
} catch (Exception $e) {
    echo 'Exception when calling NetworkBulkFeedsApi->deleteNetworkBulkFeed: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **networkBulkFeedId** | **string**|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
