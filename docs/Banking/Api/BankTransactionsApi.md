# Astrada\Banking\BankTransactionsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getBankTransaction()**](BankTransactionsApi.md#getBankTransaction) | **GET** /bank-transactions/{subaccountId}/{transactionId} | Retrieve bank transaction |
| [**listBankTransactions()**](BankTransactionsApi.md#listBankTransactions) | **GET** /bank-transactions/{subaccountId} | List bank transactions |
| [**triggerBankTransactionWebhooks()**](BankTransactionsApi.md#triggerBankTransactionWebhooks) | **POST** /bank-transactions/{subaccountId}/webhooks | Needs banking:admin: Trigger bank transaction webhooks |


## `getBankTransaction()`

```php
getBankTransaction($subaccountId, $transactionId): \Astrada\Banking\Model\BankTransaction
```

Retrieve bank transaction

Returns detailed information about a specific bank transaction by its identifier, including match status and transaction metadata.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankTransactionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$transactionId = 9340721f-bdce-4afa-bd9d-26cceb9d2176; // string

try {
    $result = $apiInstance->getBankTransaction($subaccountId, $transactionId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankTransactionsApi->getBankTransaction: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **transactionId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankTransaction**](../Model/BankTransaction.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listBankTransactions()`

```php
listBankTransactions($subaccountId, $bankAccountId, $cardId, $startDate, $endDate, $minAmount, $maxAmount, $transactionType, $matched, $source, $limit, $cursor): \Astrada\Banking\Model\BankTransactionList
```

List bank transactions

Returns a list of bank transactions for a subaccount. Bank transactions are synced from connected financial institutions. A movement may briefly appear as its pending posting until the posted transaction replaces it (the pending row is then removed from the feed).  By default, `GET /bank-transactions/{subaccountId}` returns transactions ordered by the latest `date`.  This endpoint supports cursor-based pagination and various filters including date range, amount range, and match status.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankTransactionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$bankAccountId = 2b9c1e77-5a3d-4c8b-9f21-6d0e4a7b8c90; // string | Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions).
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$startDate = 2025-10-01; // \DateTime | Filter results from this date (inclusive), in YYYY-MM-DD format
$endDate = 2025-10-31; // \DateTime | Filter results up to this date (inclusive), in YYYY-MM-DD format
$minAmount = 10; // float | Filter transactions with an amount greater than or equal to this value
$maxAmount = 500; // float | Filter transactions with an amount less than or equal to this value
$transactionType = debit; // string | Filter bank transactions by transaction type
$matched = true; // string | Filter bank transactions by match status. Set to `true` to return only matched transactions, or `false` for unmatched.
$source = 'source_example'; // string | Filter transactions by source.
$limit = 250; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listBankTransactions($subaccountId, $bankAccountId, $cardId, $startDate, $endDate, $minAmount, $maxAmount, $transactionType, $matched, $source, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankTransactionsApi->listBankTransactions: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **bankAccountId** | **string**| Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions). | [optional] |
| **cardId** | **string**|  | [optional] |
| **startDate** | **\DateTime**| Filter results from this date (inclusive), in YYYY-MM-DD format | [optional] |
| **endDate** | **\DateTime**| Filter results up to this date (inclusive), in YYYY-MM-DD format | [optional] |
| **minAmount** | **float**| Filter transactions with an amount greater than or equal to this value | [optional] |
| **maxAmount** | **float**| Filter transactions with an amount less than or equal to this value | [optional] |
| **transactionType** | **string**| Filter bank transactions by transaction type | [optional] |
| **matched** | **string**| Filter bank transactions by match status. Set to &#x60;true&#x60; to return only matched transactions, or &#x60;false&#x60; for unmatched. | [optional] |
| **source** | **string**| Filter transactions by source. | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 250] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Banking\Model\BankTransactionList**](../Model/BankTransactionList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `triggerBankTransactionWebhooks()`

```php
triggerBankTransactionWebhooks($subaccountId, $bankTransactionWebhooksParams): \Astrada\Banking\Model\BankTransactionWebhooksResult
```

Needs banking:admin: Trigger bank transaction webhooks

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Manually triggers webhook delivery for specified bank transactions. This can be used to re-emit webhooks that may have been missed or to force re-matching of transactions.  You can specify which webhook event types to emit: `banktransaction.created` for transaction data or `transaction.match.created` for match results.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankTransactionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$bankTransactionWebhooksParams = {"ids":["7f2a9c4e-3b1d-4e8f-a5c7-6d0e2f9b8a3c"],"webhooks":["banktransaction.created","transaction.match.created"],"forceRematch":false}; // \Astrada\Banking\Model\BankTransactionWebhooksParams | Webhook trigger request

try {
    $result = $apiInstance->triggerBankTransactionWebhooks($subaccountId, $bankTransactionWebhooksParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankTransactionsApi->triggerBankTransactionWebhooks: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **bankTransactionWebhooksParams** | [**\Astrada\Banking\Model\BankTransactionWebhooksParams**](../Model/BankTransactionWebhooksParams.md)| Webhook trigger request | |

### Return type

[**\Astrada\Banking\Model\BankTransactionWebhooksResult**](../Model/BankTransactionWebhooksResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
