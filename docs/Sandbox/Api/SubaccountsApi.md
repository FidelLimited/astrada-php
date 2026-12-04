# Astrada\Sandbox\SubaccountsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**deleteSubaccount()**](SubaccountsApi.md#deleteSubaccount) | **DELETE** /subaccounts/{subaccountId} | Delete subaccount (sandbox only) |


## `deleteSubaccount()`

```php
deleteSubaccount($subaccountId)
```

Delete subaccount (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`), for clearing test data between runs. Production has no delete call: there you deactivate card subscriptions with `PATCH`.  Deletes a subaccount and everything under it, and cannot be undone. Its bank links (with their bank accounts, bank transactions and matches) go first, then every card subscription, card, cardholder, stored token, transaction, network bulk feed and webhook of the subaccount.  The call returns when the delete has finished: `204` when it is done, `502` when a step failed. Retrying a failed delete is always safe: completed steps are skipped on replay.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SubaccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string

try {
    $apiInstance->deleteSubaccount($subaccountId);
} catch (Exception $e) {
    echo 'Exception when calling SubaccountsApi->deleteSubaccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |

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
