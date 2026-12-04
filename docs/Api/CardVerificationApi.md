# Astrada\CardVerificationApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getCardVerification()**](CardVerificationApi.md#getCardVerification) | **GET** /card-verifications/3ds/{verificationId} | Retrieve 3DS verification |
| [**listCardVerifications()**](CardVerificationApi.md#listCardVerifications) | **GET** /card-verifications/3ds | List a card&#39;s 3DS verifications |
| [**unlockCardVerificationAttempts()**](CardVerificationApi.md#unlockCardVerificationAttempts) | **POST** /card-verifications/unlock | Unlock a card&#39;s verification attempt lockout |


## `getCardVerification()`

```php
getCardVerification($verificationId): \Astrada\Model\CardVerification
```

Retrieve 3DS verification

Returns the current status and detailed information of a specific 3DS verification by its identifier.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardVerificationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$verificationId = 9cac38a2-6584-4c1f-92fd-85223774979b; // string

try {
    $result = $apiInstance->getCardVerification($verificationId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardVerificationApi->getCardVerification: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **verificationId** | **string**|  | |

### Return type

[**\Astrada\Model\CardVerification**](../Model/CardVerification.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listCardVerifications()`

```php
listCardVerifications($cardId, $state): \Astrada\Model\CardVerificationList
```

List a card's 3DS verifications

List the 3DS verifications for a card, most recent first. Use the optional `state` filter (e.g. `state=failed`) to retrieve only failed verifications; each failed verification carries a `failureReason` explaining why it failed. This includes cards declined synchronously at creation (the `POST` returned `400`): those attempts are persisted as failed verifications with `currentStepId: null`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardVerificationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$state = 'state_example'; // string | Optional filter to retrieve only verifications in the given state.

try {
    $result = $apiInstance->listCardVerifications($cardId, $state);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardVerificationApi->listCardVerifications: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cardId** | **string**|  | |
| **state** | **string**| Optional filter to retrieve only verifications in the given state. | [optional] |

### Return type

[**\Astrada\Model\CardVerificationList**](../Model/CardVerificationList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `unlockCardVerificationAttempts()`

```php
unlockCardVerificationAttempts($cardVerificationUnlockParams): \Astrada\Model\CardVerificationUnlockResult
```

Unlock a card's verification attempt lockout

Clear the cross-network verification **attempt lockout** for a card, identified by its `cardId`. This re-enables verification attempts for the card after it has been throttled by too many recent hard failures; the account-scoped, cross-network throttle that protects the non-HIGHEST tiers. Idempotent: unlocking a card that has no active lock succeeds and clears nothing. The HIGHEST per-fingerprint lockout is **not** affected by this endpoint.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardVerificationApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cardVerificationUnlockParams = {"cardId":"00cdba2d-01f0-46bb-b34a-c76d9699e991"}; // \Astrada\Model\CardVerificationUnlockParams

try {
    $result = $apiInstance->unlockCardVerificationAttempts($cardVerificationUnlockParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardVerificationApi->unlockCardVerificationAttempts: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cardVerificationUnlockParams** | [**\Astrada\Model\CardVerificationUnlockParams**](../Model/CardVerificationUnlockParams.md)|  | |

### Return type

[**\Astrada\Model\CardVerificationUnlockResult**](../Model/CardVerificationUnlockResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
