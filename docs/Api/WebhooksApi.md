# Astrada\WebhooksApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**createWebhook()**](WebhooksApi.md#createWebhook) | **POST** /webhooks | Create webhook |
| [**deleteWebhook()**](WebhooksApi.md#deleteWebhook) | **DELETE** /webhooks/{webhookId} | Delete webhook |
| [**getWebhook()**](WebhooksApi.md#getWebhook) | **GET** /webhooks/{webhookId} | Retrieve webhook |
| [**listWebhooks()**](WebhooksApi.md#listWebhooks) | **GET** /webhooks | List webhooks |
| [**updateWebhook()**](WebhooksApi.md#updateWebhook) | **PATCH** /webhooks/{webhookId} | Update webhook |


## `createWebhook()`

```php
createWebhook($webhookCreateParams, $idempotencyKey): \Astrada\Model\WebhookCreateResult
```

Create webhook

Registers a new webhook for capturing event notifications.  A `subaccountId` that is not one of your subaccounts is refused with `400` \"Request parameters are invalid\", and its `errors` list holds \"Given subaccount does not exist\".

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\WebhooksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$webhookCreateParams = {"url":"https://example-api.com/path","description":"Example of Webhook description","eventTypes":["transactionmessage.created"],"subaccountId":"f297d659-c13d-4219-aeaa-e10a845140a5"}; // \Astrada\Model\WebhookCreateParams
$idempotencyKey = 9b2f6c1e-3d7a-4f0b-8e51-2a6d4c9f7e10; // string | Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request's status and body, with the `Idempotent-Replayed: true` header. That includes a `4xx` answer, such as a `400` for a bad field: fix the body and send it with a new key. A first request that ended in a `429` or a `5xx` is not stored, so a retry runs the create again.  The same key with a different body answers `422` with code `IDEMPOTENCY_KEY_REUSED`. A retry that arrives while the first request is still running answers `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT`; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this `409` can last up to 60 seconds, until that attempt's lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers `400` with code `IDEMPOTENCY_KEY_INVALID`. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers `503` without running; retry it with the same key.

try {
    $result = $apiInstance->createWebhook($webhookCreateParams, $idempotencyKey);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling WebhooksApi->createWebhook: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **webhookCreateParams** | [**\Astrada\Model\WebhookCreateParams**](../Model/WebhookCreateParams.md)|  | |
| **idempotencyKey** | **string**| Optional. A unique value you choose for this create, so that sending the request again cannot create a second object. Use a new random UUID for each new create, and send the same key with the same body when you retry it.  For 24 hours after the first request, a request with the same key, method and path from the same account is not run again: it gets the first request&#39;s status and body, with the &#x60;Idempotent-Replayed: true&#x60; header. That includes a &#x60;4xx&#x60; answer, such as a &#x60;400&#x60; for a bad field: fix the body and send it with a new key. A first request that ended in a &#x60;429&#x60; or a &#x60;5xx&#x60; is not stored, so a retry runs the create again.  The same key with a different body answers &#x60;422&#x60; with code &#x60;IDEMPOTENCY_KEY_REUSED&#x60;. A retry that arrives while the first request is still running answers &#x60;409&#x60; with code &#x60;IDEMPOTENCY_KEY_IN_FLIGHT&#x60;; send it again after a second or two. After an attempt that got no answer (for example one that timed out), this &#x60;409&#x60; can last up to 60 seconds, until that attempt&#39;s lock on the key runs out.  At most 255 printable ASCII characters, without spaces; any other value answers &#x60;400&#x60; with code &#x60;IDEMPOTENCY_KEY_INVALID&#x60;. The backend SDKs send one on every create that lists this header and retry those creates with the same key. If Astrada cannot check the key, the request answers &#x60;503&#x60; without running; retry it with the same key. | [optional] |

### Return type

[**\Astrada\Model\WebhookCreateResult**](../Model/WebhookCreateResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `deleteWebhook()`

```php
deleteWebhook($webhookId)
```

Delete webhook

Remove a configured webhook by its identifier. Results in the resource being deleted and no longer available.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\WebhooksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$webhookId = 3c750084-a60f-478c-ab91-c53567d11fac; // string

try {
    $apiInstance->deleteWebhook($webhookId);
} catch (Exception $e) {
    echo 'Exception when calling WebhooksApi->deleteWebhook: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **webhookId** | **string**|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getWebhook()`

```php
getWebhook($webhookId): \Astrada\Model\Webhook
```

Retrieve webhook

Returns detailed information about a specific webhook by its identifier, including its configuration and event subscription details.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\WebhooksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$webhookId = 3c750084-a60f-478c-ab91-c53567d11fac; // string

try {
    $result = $apiInstance->getWebhook($webhookId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling WebhooksApi->getWebhook: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **webhookId** | **string**|  | |

### Return type

[**\Astrada\Model\Webhook**](../Model/Webhook.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listWebhooks()`

```php
listWebhooks($subaccountId, $limit, $cursor): \Astrada\Model\WebhookList
```

List webhooks

Returns all webhooks configured under the account, optionally filtered by subaccount, including details on the events each webhook is subscribed to.  This endpoint supports [cursor-based pagination](https://docs.astrada.co/reference/pagination).

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\WebhooksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$limit = 50; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listWebhooks($subaccountId, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling WebhooksApi->listWebhooks: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 50] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Model\WebhookList**](../Model/WebhookList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateWebhook()`

```php
updateWebhook($webhookId, $webhookUpdateParams): \Astrada\Model\Webhook
```

Update webhook

Updates the configuration of an existing webhook, allowing changes to the event subscriptions or notification URL.  Only `url`, `description`, `eventTypes` and `enabled` can be sent. Any other field, `subaccountId` included, is refused with `400`: a webhook's subaccount can't be changed.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\WebhooksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$webhookId = 3c750084-a60f-478c-ab91-c53567d11fac; // string
$webhookUpdateParams = new \Astrada\Model\WebhookUpdateParams(); // \Astrada\Model\WebhookUpdateParams

try {
    $result = $apiInstance->updateWebhook($webhookId, $webhookUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling WebhooksApi->updateWebhook: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **webhookId** | **string**|  | |
| **webhookUpdateParams** | [**\Astrada\Model\WebhookUpdateParams**](../Model/WebhookUpdateParams.md)|  | |

### Return type

[**\Astrada\Model\Webhook**](../Model/Webhook.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
