# Astrada\Sandbox\SandboxSimulationApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**simulateBulkFeedFileGl()**](SandboxSimulationApi.md#simulateBulkFeedFileGl) | **POST** /simulate/ingestion/amex-gl | Simulate an American Express bulk file (sandbox only) |
| [**simulateBulkFeedFileSmartdata()**](SandboxSimulationApi.md#simulateBulkFeedFileSmartdata) | **POST** /simulate/ingestion/smartdata | Simulate a Mastercard bulk file (sandbox only) |
| [**simulateBulkFeedFileVbds()**](SandboxSimulationApi.md#simulateBulkFeedFileVbds) | **POST** /simulate/ingestion/vbds | Simulate a pulled Visa bulk feed delivery (sandbox only) |
| [**simulateBulkFeedFileVcf()**](SandboxSimulationApi.md#simulateBulkFeedFileVcf) | **POST** /simulate/ingestion/vcf | Simulate a Visa bulk file (sandbox only) |
| [**simulateTransaction()**](SandboxSimulationApi.md#simulateTransaction) | **POST** /simulate/transactions | Simulate a transaction (sandbox only) |
| [**simulateTransactionMessage()**](SandboxSimulationApi.md#simulateTransactionMessage) | **POST** /simulate/transactions/{transactionId} | Simulate a transaction message (sandbox only) |
| [**simulateTransactionScenario()**](SandboxSimulationApi.md#simulateTransactionScenario) | **POST** /simulate/transaction/scenario | Simulate a transaction scenario (sandbox only) |


## `simulateBulkFeedFileGl()`

```php
simulateBulkFeedFileGl($simulateBulkFeedFileGlRequest)
```

Simulate an American Express bulk file (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Creates a simulated American Express bulk-enrollment file, plus a companion settlement file when `transactionsPerCard` is above `0`, and processes it as if American Express had delivered it. The call returns `202 Accepted` at once; enrolled cards appear as card subscriptions when processing finishes, and their settlements follow shortly after.  A bulk feed must already exist for the `networkReference`, created with `POST /network-bulk-feeds`.  `cardCount` replays the fixed head of the sandbox account pool (encrypted feeds; for tokenized feeds see below): the same accounts every call, so once enrolled in a subaccount they deduplicate (no new `cardsubscription.created`), exactly like a file that is delivered twice. `newCardCount` draws accounts the subaccount has never seen from a reserved pool, so every call enrolls that many new cards. All included cards get `transactionsPerCard` transactions with fresh ids and recent dates, so repeat calls always produce `transaction.*` webhooks.  For a feed registered `tokenized` (see `panFormat` on `POST /network-bulk-feeds`), `cardCount` draws American Express network tokens instead of raw card numbers, and `newCardCount` is not supported (there is no tokenized new-card pool).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateBulkFeedFileGlRequest = {"networkReference":"R12345","cardCount":5}; // \Astrada\Sandbox\Model\SimulateBulkFeedFileGlRequest

try {
    $apiInstance->simulateBulkFeedFileGl($simulateBulkFeedFileGlRequest);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateBulkFeedFileGl: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateBulkFeedFileGlRequest** | [**\Astrada\Sandbox\Model\SimulateBulkFeedFileGlRequest**](../Model/SimulateBulkFeedFileGlRequest.md)|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateBulkFeedFileSmartdata()`

```php
simulateBulkFeedFileSmartdata($simulateBulkFeedFileSmartdataRequest)
```

Simulate a Mastercard bulk file (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Creates a simulated Mastercard bulk-enrollment file and processes it as if Mastercard had delivered it. The call returns `202 Accepted` at once; enrolled cards appear as card subscriptions when processing finishes.  A bulk feed must already exist for the `networkReference`, created with `POST /network-bulk-feeds`.  `cardCount` replays the fixed head of the sandbox test-card pool: the same cards every call, so once enrolled in a subaccount they deduplicate (no new `cardsubscription.created`), exactly like a file that is delivered twice. `newCardCount` draws cards the subaccount has never seen from a reserved pool, so every call enrolls that many new cards. All included cards get `transactionsPerCard` transactions with fresh references and recent dates, so repeat calls always produce `transaction.*` webhooks.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateBulkFeedFileSmartdataRequest = {"networkReference":"G1234567","cardCount":5}; // \Astrada\Sandbox\Model\SimulateBulkFeedFileSmartdataRequest

try {
    $apiInstance->simulateBulkFeedFileSmartdata($simulateBulkFeedFileSmartdataRequest);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateBulkFeedFileSmartdata: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateBulkFeedFileSmartdataRequest** | [**\Astrada\Sandbox\Model\SimulateBulkFeedFileSmartdataRequest**](../Model/SimulateBulkFeedFileSmartdataRequest.md)|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateBulkFeedFileVbds()`

```php
simulateBulkFeedFileVbds($simulateBulkFeedFileVbdsRequest)
```

Simulate a pulled Visa bulk feed delivery (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Simulates one delivery on a Visa bulk feed of `type: VBDS`, the kind Astrada pulls from Visa instead of receiving a file. The delivery enrolls cards and, when `transactionsPerCard` is above `0`, adds settlements for them. The call returns `202 Accepted` at once; enrolled cards appear as card subscriptions when processing finishes.  A bulk feed must already exist for the `networkReference`, created with `POST /network-bulk-feeds`; otherwise the call returns `400`.  `cardCount` replays the fixed head of the sandbox card pool: the same cards every call, so once enrolled in a subaccount they deduplicate (no new `cardsubscription.created`), exactly like a delivery that arrives twice. `newCardCount` draws cards the subaccount has never seen from a reserved pool, so every call enrolls that many new cards. All included cards get `transactionsPerCard` transactions with fresh ids and recent dates, so repeat calls always produce `transaction.*` webhooks.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateBulkFeedFileVbdsRequest = {"networkReference":"1_12345_67890_54321","cardCount":5}; // \Astrada\Sandbox\Model\SimulateBulkFeedFileVbdsRequest

try {
    $apiInstance->simulateBulkFeedFileVbds($simulateBulkFeedFileVbdsRequest);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateBulkFeedFileVbds: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateBulkFeedFileVbdsRequest** | [**\Astrada\Sandbox\Model\SimulateBulkFeedFileVbdsRequest**](../Model/SimulateBulkFeedFileVbdsRequest.md)|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateBulkFeedFileVcf()`

```php
simulateBulkFeedFileVcf($simulateBulkFeedFileVcfRequest)
```

Simulate a Visa bulk file (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Creates a simulated Visa bulk-enrollment file (a feed of `type: VCF`) and processes it as if Visa had delivered it. The call returns `202 Accepted` at once; enrolled cards appear as card subscriptions when processing finishes.  A bulk feed must already exist for the `networkReference`, created with `POST /network-bulk-feeds`.  `cardCount` replays the fixed head of the sandbox test-card pool: the same cards every call, so once enrolled in a subaccount they deduplicate (no new `cardsubscription.created`), exactly like a file that is delivered twice. `newCardCount` draws cards the subaccount has never seen from a reserved pool, so every call enrolls that many new cards. All included cards get `transactionsPerCard` transactions with fresh references and recent dates, so repeat calls always produce `transaction.*` webhooks.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateBulkFeedFileVcfRequest = {"networkReference":"1_123_45_6789","cardCount":5}; // \Astrada\Sandbox\Model\SimulateBulkFeedFileVcfRequest

try {
    $apiInstance->simulateBulkFeedFileVcf($simulateBulkFeedFileVcfRequest);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateBulkFeedFileVcf: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateBulkFeedFileVcfRequest** | [**\Astrada\Sandbox\Model\SimulateBulkFeedFileVcfRequest**](../Model/SimulateBulkFeedFileVcfRequest.md)|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateTransaction()`

```php
simulateTransaction($simulateTransactionRequest): \Astrada\Sandbox\Model\SimulateTransactionAccepted
```

Simulate a transaction (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Starts a new simulated transaction on an enrolled card by publishing one transaction message, an authorization or a settlement, as if a card network had sent it. Follow it with `POST /simulate/transactions/{transactionId}` to add further messages to the transaction.  Besides `simulation:write`, the access token needs `cards:read`: the card is read from the public API to resolve its subaccount and network.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateTransactionRequest = {"cardId":"24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c","type":"authorization","amount":4500}; // \Astrada\Sandbox\Model\SimulateTransactionRequest

try {
    $result = $apiInstance->simulateTransaction($simulateTransactionRequest);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateTransaction: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateTransactionRequest** | [**\Astrada\Sandbox\Model\SimulateTransactionRequest**](../Model/SimulateTransactionRequest.md)|  | |

### Return type

[**\Astrada\Sandbox\Model\SimulateTransactionAccepted**](../Model/SimulateTransactionAccepted.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateTransactionMessage()`

```php
simulateTransactionMessage($transactionId, $simulateTransactionMessageRequest): \Astrada\Sandbox\Model\SimulateTransactionAccepted
```

Simulate a transaction message (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Publishes one more transaction message (authorization, adjustment, reversal, settlement or refund) on an existing sandbox transaction. The transaction can have been created by `POST /simulate/transactions` or by the scenario endpoint; take its id from the `transaction.created` webhook or from `GET /transactions?transactionMessageId=`.  Besides `simulation:write`, the access token needs `transactions:read` and `transaction-messages:read`: the transaction and its messages are read from the public API to carry over the network reference and the current hold and settled amounts.  `adjustment` and `reversal` are checked against the hold Astrada has processed so far and rejected with `409` when there is nothing to adjust or reverse. The check is best effort: a step published immediately after another may see the earlier state.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$transactionId = 9340721f-bdce-4afa-bd9d-26cceb9d2176; // string
$simulateTransactionMessageRequest = {"type":"settlement"}; // \Astrada\Sandbox\Model\SimulateTransactionMessageRequest

try {
    $result = $apiInstance->simulateTransactionMessage($transactionId, $simulateTransactionMessageRequest);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateTransactionMessage: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **transactionId** | **string**|  | |
| **simulateTransactionMessageRequest** | [**\Astrada\Sandbox\Model\SimulateTransactionMessageRequest**](../Model/SimulateTransactionMessageRequest.md)|  | |

### Return type

[**\Astrada\Sandbox\Model\SimulateTransactionAccepted**](../Model/SimulateTransactionAccepted.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `simulateTransactionScenario()`

```php
simulateTransactionScenario($simulateTransactionScenarioRequest): \Astrada\Sandbox\Model\SimulateTransactionScenarioAccepted
```

Simulate a transaction scenario (sandbox only)

Works in the sandbox only (`https://api.sandbox.astrada.co`). Production has no such call.  Runs a predefined transaction scenario, such as a purchase followed by a refund, on an enrolled card. The call publishes every transaction message of the scenario as if a card network had sent them and returns `202 Accepted` with their ids. The transactions arrive asynchronously through the `transaction.created` and `transaction.updated` webhooks.  The call uses `cards:read`, if your access token has it, to read the card. When the request has no `network`, the scenario then runs on the card's own network, so message times look the way production sends them for that network. The response says which network was used in `network`, and where it came from in `networkSource`.  A card that is read but belongs to another subaccount than `subaccountId` is refused with `422`, and nothing is published. When the card cannot be read (the token lacks `cards:read`, the card is not found, or the read fails), the call still returns `202` and runs on the scenario's own default network, with `networkSource` set to `scenarioDefault`. If no transaction appears, check that `cardId` is enrolled in `subaccountId`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Sandbox\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Sandbox\Api\SandboxSimulationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$simulateTransactionScenarioRequest = {"scenario":"simple_purchase","cardId":"24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c","subaccountId":"f297d659-c13d-4219-aeaa-e10a845140a5","amount":1500,"currency":"USD"}; // \Astrada\Sandbox\Model\SimulateTransactionScenarioRequest

try {
    $result = $apiInstance->simulateTransactionScenario($simulateTransactionScenarioRequest);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SandboxSimulationApi->simulateTransactionScenario: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **simulateTransactionScenarioRequest** | [**\Astrada\Sandbox\Model\SimulateTransactionScenarioRequest**](../Model/SimulateTransactionScenarioRequest.md)|  | |

### Return type

[**\Astrada\Sandbox\Model\SimulateTransactionScenarioAccepted**](../Model/SimulateTransactionScenarioAccepted.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
