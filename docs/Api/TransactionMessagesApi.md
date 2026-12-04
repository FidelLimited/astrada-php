# Astrada\TransactionMessagesApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getRawTransactionMessage()**](TransactionMessagesApi.md#getRawTransactionMessage) | **GET** /transaction-messages/{transactionMessageId}/raw | Retrieve the raw transaction message |
| [**getTransactionMessage()**](TransactionMessagesApi.md#getTransactionMessage) | **GET** /transaction-messages/{transactionMessageId} | Retrieve transaction message |


## `getRawTransactionMessage()`

```php
getRawTransactionMessage($transactionMessageId): \Astrada\Model\RawTransactionMessage
```

Retrieve the raw transaction message

Return a raw transaction message by the transaction message unique identifier.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\TransactionMessagesApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$transactionMessageId = 9340721f-bdce-4afa-bd9d-26cceb9d2176; // string

try {
    $result = $apiInstance->getRawTransactionMessage($transactionMessageId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionMessagesApi->getRawTransactionMessage: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **transactionMessageId** | **string**|  | |

### Return type

[**\Astrada\Model\RawTransactionMessage**](../Model/RawTransactionMessage.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getTransactionMessage()`

```php
getTransactionMessage($transactionMessageId): \Astrada\Model\TransactionMessage
```

Retrieve transaction message

Return a transaction message by its unique identifier, including details about the transaction's type and relevant transactional data.  Transaction messages are also delivered embedded in the transaction payload: `transaction.created` and `transaction.updated` webhook payloads include a projection of every correlated message under `_embedded.messages[]`, each entry carrying its financial fields plus a per-message `superseded` marker. See [Event Types](https://docs.astrada.co/reference/event-types) for the full payload structure.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\TransactionMessagesApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$transactionMessageId = 9340721f-bdce-4afa-bd9d-26cceb9d2176; // string

try {
    $result = $apiInstance->getTransactionMessage($transactionMessageId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionMessagesApi->getTransactionMessage: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **transactionMessageId** | **string**|  | |

### Return type

[**\Astrada\Model\TransactionMessage**](../Model/TransactionMessage.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
