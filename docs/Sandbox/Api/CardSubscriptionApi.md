# Astrada\Sandbox\CardSubscriptionApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**deleteCardSubscription()**](CardSubscriptionApi.md#deleteCardSubscription) | **DELETE** /card-subscriptions/{subscriptionId} | Delete card subscription (sandbox only) |


## `deleteCardSubscription()`

```php
deleteCardSubscription($subscriptionId)
```

Delete card subscription (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`), for clearing test data between runs. Production has no delete call: there you deactivate card subscriptions with `PATCH`.  Deletes a card subscription and the data it owns, and cannot be undone. When it is the last subscription on its card, the card, cardholder, stored token and transactions are removed as well.  The call returns when the delete has finished: `204` when it is done, `502` when a step failed. Retrying a failed delete is always safe: completed steps are skipped on replay.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\CardSubscriptionApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subscriptionId = eb2ded7e-11fa-46fc-bd3e-f5b1d56fd3b3; // string

try {
    $apiInstance->deleteCardSubscription($subscriptionId);
} catch (Exception $e) {
    echo 'Exception when calling CardSubscriptionApi->deleteCardSubscription: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subscriptionId** | **string**|  | |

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
