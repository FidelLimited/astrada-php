# Astrada\SubaccountsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**createSubaccount()**](SubaccountsApi.md#createSubaccount) | **POST** /subaccounts | Create subaccount |
| [**getSubaccount()**](SubaccountsApi.md#getSubaccount) | **GET** /subaccounts/{subaccountId} | Retrieve subaccount |
| [**listSubaccounts()**](SubaccountsApi.md#listSubaccounts) | **GET** /subaccounts | List subaccounts |
| [**updateSubaccount()**](SubaccountsApi.md#updateSubaccount) | **PATCH** /subaccounts/{subaccountId} | Update subaccount configurations |


## `createSubaccount()`

```php
createSubaccount($subaccountCreateParams, $idempotencyKey): \Astrada\Model\Subaccount
```

Create subaccount

Creates a new subaccount, allowing you to set network and regional configurations.  Each network's `countries` can be set to either an array of specific ISO 3166 alpha-3 country codes, or the string `\"*\"` to inherit all countries from the parent account's capabilities for that network.  When using `\"*\"`, the subaccount will automatically reflect the parent account's current country list. If the parent account's capabilities change, subaccounts configured with `\"*\"` will inherit the updated countries.  The single and bulk enrollment configurations are optional. Countries are set per network: each one's country list is the network's `countries`, limited to the countries the account allows for that way of enrolling. The supported card types for single and bulk enrollment is CONSUMER, while the supported funding card types is DEBIT. If not provided, the block rules for both card types will default to the parent account's default block rule for that network and enrollment level. A list you send is combined with the account's defaults, so it can add blocks but never remove one of the account's defaults. Visa consumer debit and prepaid cards are blocked at the network level regardless of these settings; see `networkBlockedCards` on the subaccount.  To set the default rule on the parent account, please reach out to your account manager or support.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\SubaccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountCreateParams = {"name":"Subaccount A","configurations":{"VISA":{"countries":["USA","CAN"]},"MASTERCARD":{"countries":["USA"]}}}; // \Astrada\Model\SubaccountCreateParams
$idempotencyKey = 9b2f6c1e-3d7a-4f0b-8e51-2a6d4c9f7e10; // string | Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request's status and body, with the `Idempotent-Replayed: true` header. That includes a `4xx` answer, such as a `400` for a bad field: fix the body and send it with a new key. A first request that ended in a `429` or a `5xx` is not stored, so a retry runs the create again.  The same key with a different body answers `422` with code `IDEMPOTENCY_KEY_REUSED`. A retry that arrives while the first request is still running answers `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT`; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this `409` can last up to 60 seconds, until that attempt's lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers `400` with code `IDEMPOTENCY_KEY_INVALID`. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers `503` without running; retry it with the same key.

try {
    $result = $apiInstance->createSubaccount($subaccountCreateParams, $idempotencyKey);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SubaccountsApi->createSubaccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountCreateParams** | [**\Astrada\Model\SubaccountCreateParams**](../Model/SubaccountCreateParams.md)|  | |
| **idempotencyKey** | **string**| Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request&#39;s status and body, with the &#x60;Idempotent-Replayed: true&#x60; header. That includes a &#x60;4xx&#x60; answer, such as a &#x60;400&#x60; for a bad field: fix the body and send it with a new key. A first request that ended in a &#x60;429&#x60; or a &#x60;5xx&#x60; is not stored, so a retry runs the create again.  The same key with a different body answers &#x60;422&#x60; with code &#x60;IDEMPOTENCY_KEY_REUSED&#x60;. A retry that arrives while the first request is still running answers &#x60;409&#x60; with code &#x60;IDEMPOTENCY_KEY_IN_FLIGHT&#x60;; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this &#x60;409&#x60; can last up to 60 seconds, until that attempt&#39;s lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers &#x60;400&#x60; with code &#x60;IDEMPOTENCY_KEY_INVALID&#x60;. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers &#x60;503&#x60; without running; retry it with the same key. | [optional] |

### Return type

[**\Astrada\Model\Subaccount**](../Model/Subaccount.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getSubaccount()`

```php
getSubaccount($subaccountId): \Astrada\Model\Subaccount
```

Retrieve subaccount

Returns detailed information about a specific subaccount by its identifier, including configuration details and associated data.  `_links.team-link` appears when enrollment links are enabled for the account, the token holds `card-subscriptions:create`, `card-subscriptions:write` or `subaccounts:write`, and the subaccount's card enrollment is on (its `enrollmentPolicy.cardEnrollment` is not `false`). It points to `POST /subaccounts/{subaccountId}/team-link`, which creates a team link for the subaccount. An enrollment link session's token never gets it.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\SubaccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string

try {
    $result = $apiInstance->getSubaccount($subaccountId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SubaccountsApi->getSubaccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |

### Return type

[**\Astrada\Model\Subaccount**](../Model/Subaccount.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listSubaccounts()`

```php
listSubaccounts($cursor, $limit): \Astrada\Model\SubaccountList
```

List subaccounts

Returns a list of all subaccounts associated with the account.  This endpoint supports [cursor-based pagination](https://docs.astrada.co/reference/pagination).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\SubaccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list
$limit = 50; // int | Maximum number of items to return

try {
    $result = $apiInstance->listSubaccounts($cursor, $limit);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SubaccountsApi->listSubaccounts: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 50] |

### Return type

[**\Astrada\Model\SubaccountList**](../Model/SubaccountList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateSubaccount()`

```php
updateSubaccount($subaccountId, $subaccountUpdateParams): \Astrada\Model\SubaccountUpdateResult
```

Update subaccount configurations

Update a subaccount name and configurations. All updated configurations are validated against the capabilities of the main account to ensure compliance. It is possible to add new networks and/or regions but it is not possible to remove any configurations that were previously set. `configurations` replaces the whole object: send every network the subaccount has (a network left out is refused with `Delete a configuration is not supported.`), and every block list you want to keep (a block list left out goes back to the account's default).  Each network's `countries` can be set to either an array of specific ISO 3166 alpha-3 country codes, or the string `\"*\"` to inherit all countries from the parent account's capabilities for that network.  When using `\"*\"`, the subaccount will automatically reflect the parent account's current country list. If the parent account's capabilities change, subaccounts configured with `\"*\"` will inherit the updated countries.  The single and bulk enrollment configurations are optional. Countries are set per network: each one's country list is the network's `countries`, limited to the countries the account allows for that way of enrolling. The supported card types for single and bulk enrollment is CONSUMER, while the supported funding card types is DEBIT. If not provided, the block rules for both card types will default to the parent account's default block rule for that network and enrollment level. A list you send is combined with the account's defaults, so it can add blocks but never remove one of the account's defaults. Visa consumer debit and prepaid cards are blocked at the network level regardless of these settings; see `networkBlockedCards` on the subaccount.  To set the default rule on the parent account, please reach out to your account manager or support.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\SubaccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 24c4f90d-ab3b-4f6e-8a1d-d251a4fcf34c; // string
$subaccountUpdateParams = {"enrollmentPolicy":{"bankEnrollment":"on","bulkEnrolment":"suggested","linkAnotherCard":false}}; // \Astrada\Model\SubaccountUpdateParams

try {
    $result = $apiInstance->updateSubaccount($subaccountId, $subaccountUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling SubaccountsApi->updateSubaccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | |
| **subaccountUpdateParams** | [**\Astrada\Model\SubaccountUpdateParams**](../Model/SubaccountUpdateParams.md)|  | |

### Return type

[**\Astrada\Model\SubaccountUpdateResult**](../Model/SubaccountUpdateResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
