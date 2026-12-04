# Astrada\CardApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getCard()**](CardApi.md#getCard) | **GET** /cards/{cardId} | Retrieve card |
| [**getCardholder()**](CardApi.md#getCardholder) | **GET** /cards/{cardId}/cardholder | Retrieve cardholder information |
| [**listCards()**](CardApi.md#listCards) | **GET** /cards | List cards |
| [**updateCardholder()**](CardApi.md#updateCardholder) | **PATCH** /cards/{cardId}/cardholder | Update cardholder information |


## `getCard()`

```php
getCard($cardId, $expand): \Astrada\Model\Card
```

Retrieve card

Returns detailed information about a specific card by its identifier.  Add `expand=cardholder` to embed the cardholder under `_embedded` in the same response instead of calling `GET /cards/{cardId}/cardholder` separately. The embedded body is the exact body that endpoint serves and requires its `cardholder:read` scope.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cardId = 6d18f5bb-b9d6-4237-97c2-44b1bdb71d6b; // string
$expand = ["cardholder"]; // string[] | Embed the card's related `cardholder` resource under `_embedded` so one call returns the card together with its cardholder instead of a follow-up `GET /cards/{cardId}/cardholder`.  - `cardholder` embeds the cardholder exactly as `GET /cards/{cardId}/cardholder` serves it and   requires the `cardholder:read` scope.  A request asking to expand a resource its credentials cannot read is refused with `403` (`Missing scope 'cardholder:read'`). When the card has no cardholder, the `cardholder` key is absent from `_embedded`; `_links` are unchanged.  Send `expand=cardholder`. A repeated `expand` key, an empty value or an unknown value is refused with `400`.

try {
    $result = $apiInstance->getCard($cardId, $expand);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardApi->getCard: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cardId** | **string**|  | |
| **expand** | [**string[]**](../Model/string.md)| Embed the card&#39;s related &#x60;cardholder&#x60; resource under &#x60;_embedded&#x60; so one call returns the card together with its cardholder instead of a follow-up &#x60;GET /cards/{cardId}/cardholder&#x60;.  - &#x60;cardholder&#x60; embeds the cardholder exactly as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it and   requires the &#x60;cardholder:read&#x60; scope.  A request asking to expand a resource its credentials cannot read is refused with &#x60;403&#x60; (&#x60;Missing scope &#39;cardholder:read&#39;&#x60;). When the card has no cardholder, the &#x60;cardholder&#x60; key is absent from &#x60;_embedded&#x60;; &#x60;_links&#x60; are unchanged.  Send &#x60;expand&#x3D;cardholder&#x60;. A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |

### Return type

[**\Astrada\Model\Card**](../Model/Card.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getCardholder()`

```php
getCardholder($cardId): \Astrada\Model\Cardholder
```

Retrieve cardholder information

Returns the card's current cardholder information. Answers `404` when the card has no cardholder.  For the company and legal entity the card belonged to at the time of a given transaction, use `expand=cardholder` on that transaction instead: `GET /transactions/{transactionId}?expand=cardholder`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cardId = 6d18f5bb-b9d6-4237-97c2-44b1bdb71d6b; // string

try {
    $result = $apiInstance->getCardholder($cardId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardApi->getCardholder: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cardId** | **string**|  | |

### Return type

[**\Astrada\Model\Cardholder**](../Model/Cardholder.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listCards()`

```php
listCards($country, $expiryMonth, $expiryYear, $subaccountId, $networkBulkFeedId, $expand, $limit, $offset): \Astrada\Model\CardList
```

List cards

Returns a list of all cards linked to the account.  By default, `GET /cards` returns cards ordered by the latest updatedAt. You can combine the different filters as documented.  Use `networkBulkFeedId` to filter the list to cards enrolled through a given network bulk feed. An unknown feed id returns an empty page. It combines with `expand=cardholder`.  Use `expand=cardholder` to embed each card's cardholder under `_embedded` in the same response instead of calling `GET /cards/{cardId}/cardholder` per item. The embedded body is the exact body that endpoint serves and requires its `cardholder:read` scope. Pagination links preserve `expand` like any other parameter.  This endpoint supports [offset-based pagination](https://docs.astrada.co/reference/pagination).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$country = USA; // string | Only return cards issued in this country, as an upper-case ISO 3166-1 alpha-3 code (for example `USA` or `DNK`). The match is exact, and a code no card has returns an empty page.
$expiryMonth = 6; // int | The card expiration month
$expiryYear = 2024; // int | The card expiration year
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$networkBulkFeedId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$expand = ["cardholder"]; // string[] | Embed the card's related `cardholder` resource under `_embedded` so one call returns the card together with its cardholder instead of a follow-up `GET /cards/{cardId}/cardholder`.  - `cardholder` embeds the cardholder exactly as `GET /cards/{cardId}/cardholder` serves it and   requires the `cardholder:read` scope.  A request asking to expand a resource its credentials cannot read is refused with `403` (`Missing scope 'cardholder:read'`). When the card has no cardholder, the `cardholder` key is absent from `_embedded`; `_links` are unchanged.  Send `expand=cardholder`. A repeated `expand` key, an empty value or an unknown value is refused with `400`.
$limit = 50; // int | Maximum number of items to return
$offset = 20; // int | The offset to use for pagination. Identifies the position of the first item returned in the collection

try {
    $result = $apiInstance->listCards($country, $expiryMonth, $expiryYear, $subaccountId, $networkBulkFeedId, $expand, $limit, $offset);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardApi->listCards: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **country** | **string**| Only return cards issued in this country, as an upper-case ISO 3166-1 alpha-3 code (for example &#x60;USA&#x60; or &#x60;DNK&#x60;). The match is exact, and a code no card has returns an empty page. | [optional] |
| **expiryMonth** | **int**| The card expiration month | [optional] |
| **expiryYear** | **int**| The card expiration year | [optional] |
| **subaccountId** | **string**|  | [optional] |
| **networkBulkFeedId** | **string**|  | [optional] |
| **expand** | [**string[]**](../Model/string.md)| Embed the card&#39;s related &#x60;cardholder&#x60; resource under &#x60;_embedded&#x60; so one call returns the card together with its cardholder instead of a follow-up &#x60;GET /cards/{cardId}/cardholder&#x60;.  - &#x60;cardholder&#x60; embeds the cardholder exactly as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it and   requires the &#x60;cardholder:read&#x60; scope.  A request asking to expand a resource its credentials cannot read is refused with &#x60;403&#x60; (&#x60;Missing scope &#39;cardholder:read&#39;&#x60;). When the card has no cardholder, the &#x60;cardholder&#x60; key is absent from &#x60;_embedded&#x60;; &#x60;_links&#x60; are unchanged.  Send &#x60;expand&#x3D;cardholder&#x60;. A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 50] |
| **offset** | **int**| The offset to use for pagination. Identifies the position of the first item returned in the collection | [optional] [default to 0] |

### Return type

[**\Astrada\Model\CardList**](../Model/CardList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateCardholder()`

```php
updateCardholder($cardId, $cardholderUpdateParams): \Astrada\Model\Cardholder
```

Update cardholder information

Updates cardholder information for a specific card. Use this endpoint on a single-enrolled card to simulate the cardholder data that would typically be received through a Network Bulk Feed. This is useful for testing how your integration handles bulk-enrolled cards when you have no bulk program to test with.  A card that was itself enrolled through a Network Bulk Feed gets its cardholder data from the feed, and this endpoint answers `422` for it.  **Note:** This endpoint requires the `cardholder:write` scope and must be directly enabled by Astrada.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\CardApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$cardId = 6d18f5bb-b9d6-4237-97c2-44b1bdb71d6b; // string
$cardholderUpdateParams = new \Astrada\Model\CardholderUpdateParams(); // \Astrada\Model\CardholderUpdateParams

try {
    $result = $apiInstance->updateCardholder($cardId, $cardholderUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling CardApi->updateCardholder: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **cardId** | **string**|  | |
| **cardholderUpdateParams** | [**\Astrada\Model\CardholderUpdateParams**](../Model/CardholderUpdateParams.md)|  | |

### Return type

[**\Astrada\Model\Cardholder**](../Model/Cardholder.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
