# Astrada\Banking\TransactionMatchesApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getTransactionMatch()**](TransactionMatchesApi.md#getTransactionMatch) | **GET** /transaction-matches/{subaccountId}/{transactionMatchId} | Retrieve transaction match |
| [**listTransactionMatches()**](TransactionMatchesApi.md#listTransactionMatches) | **GET** /transaction-matches/{subaccountId} | List transaction matches |


## `getTransactionMatch()`

```php
getTransactionMatch($subaccountId, $transactionMatchId): \Astrada\Banking\Model\TransactionMatch
```

Retrieve transaction match

Returns detailed information about a specific transaction match, including the confidence level, numeric score, and a breakdown of the scoring factors.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\TransactionMatchesApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$transactionMatchId = c3d4e5f6-a7b8-9012-cdef-123456789012; // string

try {
    $result = $apiInstance->getTransactionMatch($subaccountId, $transactionMatchId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionMatchesApi->getTransactionMatch: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **transactionMatchId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\TransactionMatch**](../Model/TransactionMatch.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listTransactionMatches()`

```php
listTransactionMatches($subaccountId, $bankAccountId, $cardId, $bankTransactionId, $cardTransactionId, $minConfidence, $startDate, $endDate, $limit, $cursor): \Astrada\Banking\Model\TransactionMatchList
```

List transaction matches

Returns a list of transaction matches for a subaccount. Each match represents a link between a bank transaction and a card transaction, along with a confidence score and the reasoning behind the match.  By default, matches are filtered to `MEDIUM` confidence and above. Use the `minConfidence` parameter to adjust the threshold.  By default, `GET /transaction-matches/{subaccountId}` returns matches ordered by the latest `createdAt`.  This endpoint supports cursor-based pagination.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\TransactionMatchesApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$bankAccountId = 2b9c1e77-5a3d-4c8b-9f21-6d0e4a7b8c90; // string | Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions).
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$bankTransactionId = 7f2a9c4e-3b1d-4e8f-a5c7-6d0e2f9b8a3c; // string | Filter by bank transaction identifier
$cardTransactionId = a9b8c7d6-e5f4-3a2b-1c0d-9e8f7a6b5c4d; // string | Filter by the matched card transaction message's id, the `cardTransactionId` of a match. It is the `id` carried by `transactionmessage.created` and appears in `_embedded.messages[].id` on a transaction; it is not the transaction's own `id`.
$minConfidence = MEDIUM; // string | Filter transaction matches by minimum confidence level. Defaults to `MEDIUM`, which returns HIGH and MEDIUM matches.
$startDate = 2025-10-01; // \DateTime | Filter results from this date (inclusive), in YYYY-MM-DD format
$endDate = 2025-10-31; // \DateTime | Filter results up to this date (inclusive), in YYYY-MM-DD format
$limit = 250; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listTransactionMatches($subaccountId, $bankAccountId, $cardId, $bankTransactionId, $cardTransactionId, $minConfidence, $startDate, $endDate, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionMatchesApi->listTransactionMatches: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **bankAccountId** | **string**| Filter to subscriptions whose card materialized from this bank account (bank-derived subscriptions). | [optional] |
| **cardId** | **string**|  | [optional] |
| **bankTransactionId** | **string**| Filter by bank transaction identifier | [optional] |
| **cardTransactionId** | **string**| Filter by the matched card transaction message&#39;s id, the &#x60;cardTransactionId&#x60; of a match. It is the &#x60;id&#x60; carried by &#x60;transactionmessage.created&#x60; and appears in &#x60;_embedded.messages[].id&#x60; on a transaction; it is not the transaction&#39;s own &#x60;id&#x60;. | [optional] |
| **minConfidence** | **string**| Filter transaction matches by minimum confidence level. Defaults to &#x60;MEDIUM&#x60;, which returns HIGH and MEDIUM matches. | [optional] [default to &#39;MEDIUM&#39;] |
| **startDate** | **\DateTime**| Filter results from this date (inclusive), in YYYY-MM-DD format | [optional] |
| **endDate** | **\DateTime**| Filter results up to this date (inclusive), in YYYY-MM-DD format | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 250] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Banking\Model\TransactionMatchList**](../Model/TransactionMatchList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
