# Astrada\EnrollmentMethodsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getEnrollmentMethods()**](EnrollmentMethodsApi.md#getEnrollmentMethods) | **POST** /enrollment-methods | List the available enrollment methods given a card BIN |


## `getEnrollmentMethods()`

```php
getEnrollmentMethods($enrollmentMethodsParams): \Astrada\Model\EnrollmentMethodsResult
```

List the available enrollment methods given a card BIN

List the available enrollment methods given a card BIN.  The Unified Enrollment SDK v2 calls this endpoint for each card: when a person presses **Continue** on the card number screen, with the first 8 to 11 digits they typed (8 by default), and on an employee page that opens on the card form, once 8 digits are typed there. It sends the session's `subaccountId` with the digits, and asks again with the digits alone when that answers `400` or `403`. It routes the session from the answer together with `GET /bin-lookup`. The SDK token therefore needs `enrollment-methods:write`. If your own backend calls it, send up to 11 digits for the most precise answer.  Send `subaccountId` to ask whether that subaccount can enroll this card one at a time with `POST /card-subscriptions`. The response then adds `singleDecision`, from the single-enrollment controls that create runs for the subaccount, and `singleEligible` and `availableEnrollmentMethods` follow it. Create also checks the `country` sent with the card; this request has no country, so `singleDecision` does not cover that check. Without `subaccountId`, the response is about the card alone and no subaccount is read.  When Mastercard's live card data is temporarily unavailable, the response falls back to Astrada's stored card data instead of failing, and `binInfo` comes from that stored data. `bulkLikelihood` is then capped at `medium`, except for BINs with proven bulk history, which stay `proven`, so `network-bulk` is then offered only for those proven BINs. When nothing decides the grade, `bulkLikelihood` is omitted and `unavailable` lists it; `singleEligible` is then `true` and `availableEnrollmentMethods` is `[\"cardholder-single\"]`, unless `singleDecision` refuses the card. Retry later for a full answer.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\EnrollmentMethodsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$enrollmentMethodsParams = {"bin":"42424242"}; // \Astrada\Model\EnrollmentMethodsParams | Enrollment methods payload

try {
    $result = $apiInstance->getEnrollmentMethods($enrollmentMethodsParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling EnrollmentMethodsApi->getEnrollmentMethods: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **enrollmentMethodsParams** | [**\Astrada\Model\EnrollmentMethodsParams**](../Model/EnrollmentMethodsParams.md)| Enrollment methods payload | |

### Return type

[**\Astrada\Model\EnrollmentMethodsResult**](../Model/EnrollmentMethodsResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
