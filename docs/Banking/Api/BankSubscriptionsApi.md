# Astrada\Banking\BankSubscriptionsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getBankSubscription()**](BankSubscriptionsApi.md#getBankSubscription) | **GET** /bank-subscriptions/{bankSubscriptionId} | Needs banking:admin: Retrieve bank subscription |
| [**getBankSubscriptionByConnection()**](BankSubscriptionsApi.md#getBankSubscriptionByConnection) | **GET** /bank-subscriptions/by-connection/{connectionId} | Needs banking:admin: Retrieve bank subscription by connection |
| [**listBankSubscriptions()**](BankSubscriptionsApi.md#listBankSubscriptions) | **GET** /bank-subscriptions | Needs banking:admin: List bank subscriptions |


## `getBankSubscription()`

```php
getBankSubscription($bankSubscriptionId): \Astrada\Banking\Model\BankSubscription
```

Needs banking:admin: Retrieve bank subscription

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Returns detailed information about a specific bank subscription by its identifier, including the connection state and webhook configuration.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankSubscriptionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankSubscriptionId = b2c3d4e5-f6a7-8901-bcde-f12345678901; // string

try {
    $result = $apiInstance->getBankSubscription($bankSubscriptionId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankSubscriptionsApi->getBankSubscription: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankSubscriptionId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankSubscription**](../Model/BankSubscription.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getBankSubscriptionByConnection()`

```php
getBankSubscriptionByConnection($connectionId): \Astrada\Banking\Model\BankSubscription
```

Needs banking:admin: Retrieve bank subscription by connection

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Returns a bank subscription by its provider connection identifier (e.g. Plaid item ID).  This is useful when you have the provider's connection ID and need to look up the corresponding subscription.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankSubscriptionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$connectionId = conn_abc123def456; // string

try {
    $result = $apiInstance->getBankSubscriptionByConnection($connectionId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankSubscriptionsApi->getBankSubscriptionByConnection: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **connectionId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankSubscription**](../Model/BankSubscription.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listBankSubscriptions()`

```php
listBankSubscriptions($subaccountId, $state, $connectionId, $limit, $cursor): \Astrada\Banking\Model\BankSubscriptionList
```

Needs banking:admin: List bank subscriptions

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Returns a list of bank subscriptions (active connections to financial institutions) under the account.  Bank subscriptions are created automatically when a bank link enrollment is completed. Each subscription represents a connection to a single financial institution.  By default, `GET /bank-subscriptions` returns subscriptions ordered by the latest `createdAt`.  This endpoint supports cursor-based pagination.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankSubscriptionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$state = 'state_example'; // string | Filter subscriptions by state
$connectionId = 'connectionId_example'; // string | Filter subscriptions by provider connection identifier
$limit = 250; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listBankSubscriptions($subaccountId, $state, $connectionId, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankSubscriptionsApi->listBankSubscriptions: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | [optional] |
| **state** | **string**| Filter subscriptions by state | [optional] |
| **connectionId** | **string**| Filter subscriptions by provider connection identifier | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 250] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Banking\Model\BankSubscriptionList**](../Model/BankSubscriptionList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
