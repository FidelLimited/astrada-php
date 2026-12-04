# Astrada\BinLookupApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**lookupBin()**](BinLookupApi.md#lookupBin) | **GET** /bin-lookup | Lookup card information by BIN |


## `lookupBin()`

```php
lookupBin($bin): \Astrada\Model\BinLookup
```

Lookup card information by BIN

Retrieve card information such as network, type, and issuing bank by providing the card's BIN (Bank Identification Number): the first 6 to 11 digits of the card number. Never send the full card number; more than 11 digits is rejected with `400`.  The card details are found under the first 6 digits. One 6-digit BIN can be shared by issuers in several countries, so for a Mastercard card looked up with 6 to 11 digits, Astrada also runs a more precise issuer-country check on the digits sent. That check can return a different `issuerCountry`, `issuerRegion` and `issuerName` than the first 6 digits alone would. Send more digits (up to 11) for a more precise issuer country; never send the full card number.  When the digits sent match card ranges in more than one country, the response keeps the 6-digit values and adds `issuerCountryAmbiguous`, `issuerCountryCandidates`, and a `warnings` entry with code `ISSUER_COUNTRY_NOT_CONFIRMED`. In every other case none of these three fields is present.  Lookups for every other network are unaffected. If the precise check gives no answer, the request still succeeds with the 6-digit values. In sandbox the precise check is not run, so sandbox responses never include these fields.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\BinLookupApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bin = 55891900000; // string | The first 6 to 11 digits of the card number. Send digits only, and never the full card number. Input that is shorter than 6 digits, longer than 11 digits, or contains anything other than digits is rejected with `400`; longer input is not truncated.  For a Mastercard card, send more digits (up to 11) for a more precise issuer country. 11 digits gives the most precise answer.

try {
    $result = $apiInstance->lookupBin($bin);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BinLookupApi->lookupBin: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bin** | **string**| The first 6 to 11 digits of the card number. Send digits only, and never the full card number. Input that is shorter than 6 digits, longer than 11 digits, or contains anything other than digits is rejected with &#x60;400&#x60;; longer input is not truncated.  For a Mastercard card, send more digits (up to 11) for a more precise issuer country. 11 digits gives the most precise answer. | |

### Return type

[**\Astrada\Model\BinLookup**](../Model/BinLookup.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
