# Astrada\Banking\BankLinksApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**createBankLink()**](BankLinksApi.md#createBankLink) | **POST** /bank-links | Create bank link |
| [**deleteBankLink()**](BankLinksApi.md#deleteBankLink) | **DELETE** /bank-links/{bankLinkId} | Needs banking:admin: Delete bank link |
| [**getBankLink()**](BankLinksApi.md#getBankLink) | **GET** /bank-links/{bankLinkId} | Retrieve bank link |
| [**listBankLinks()**](BankLinksApi.md#listBankLinks) | **GET** /bank-links | List bank links |
| [**syncBankLink()**](BankLinksApi.md#syncBankLink) | **POST** /bank-links/{bankLinkId}/sync | Needs banking:admin: Sync bank link |
| [**updateBankLink()**](BankLinksApi.md#updateBankLink) | **PATCH** /bank-links/{bankLinkId} | Complete bank link |


## `createBankLink()`

```php
createBankLink($bankLinkCreateParams): \Astrada\Banking\Model\BankLink
```

Create bank link

Creates a new bank link to initiate a bank enrollment. The response includes a `hostedLink` URL where the user can connect their bank account via Plaid.  The hosted link expires after 4 hours. If the link expires before the user completes enrollment, retrieve the bank link via `GET /bank-links/{bankLinkId}` to get a refreshed URL.  Creating a bank link with an ID that already exists for the account will return a `409 Conflict` error, unless the existing link has expired.  A refused create returns a JSON body with `statusCode` and `message`. These errors also carry a `code`, a stable name to branch on so that you never match on `message` text (the `409` above has no `code`):  - `404` `SUBACCOUNT_NOT_FOUND`: `subaccountId` is not one of the account's subaccounts. Nothing is created. The message is `Subaccount not found for this account`. - `403` `BANK_ENROLLMENT_DISABLED`: a create is refused when the account has locked bank enrollment (`enrollmentPolicy.bankEnrollmentLocked` is `true` on the subaccount) and the subaccount's `enrollmentPolicy.bankEnrollment` value does not allow a bank link for this card. Otherwise the check does not refuse. Nothing is created. The message is `Bank linking is not enabled for this card on this account`. The body also has a `reason`: `bank-enrollment-off` when the setting is `off`, `network-not-allowed` when it does not allow the card's network, and `network-unknown` when it limits the networks and the request does not show the card's network. The card's network comes from the request: American Express when the link uses the `amex_only` customization, otherwise `bin6` (a first digit of `4` is Visa, `2` or `5` is Mastercard, and any other digit, a `3` included, is unknown). Without `bin6` it is unknown. - `403` `MASTERCARD_CLIENT_NOT_PROVISIONED` and `PLAID_EC_NOT_PROVISIONED`: the account is not set up for bank linking on that provider yet. The messages are `This account is not set up for Mastercard bank linking yet` and `This account is not set up for Plaid bank linking yet`. - `403` `PLAID_CUSTOMIZATION_NOT_PROVISIONED`: Plaid refused the Link customization this link asked for, because the account's Plaid client cannot use it, and no fallback applied. Nothing is created. The message is `This account is not fully set up for Plaid bank linking yet`. A customization other than `amex_only` (one set by the bank-linking policy's `plaidLinkCustomizationName`) answers this at once. When Plaid refuses `amex_only`, from `filters.linkCustomizationName` or from the policy, the create is retried once with the environment's pinned customization in its place, or with no customization when the environment pins none. If Plaid accepts the retry, the link is created as usual: its hosted session opens without the `amex_only` customization, and its completion is still held to American Express institutions. For `amex_only`, only a refused retry answers this error. Astrada fixes it in the account's Plaid setup, so sending the same request again does not help. - `400` `INVALID_LINK_FILTERS`: `filters` asks for more than the account's bank-linking policy allows, or for a customization that is not allowed. - `400` `PROVIDER_NOT_ENABLED_FOR_ACCOUNT`: `provider` is not enabled for the account. - `400` `PROVIDER_NOT_SUPPORTED_FOR_COUNTRY`: no provider supports `countryCode` for the chosen `provider`. - `503` `BANK_FEED_OWNER_NOT_CONFIGURED`: `persona: cardholder` in an environment where cardholder links are not set up yet. Nothing is created; a link without `persona: cardholder` still works. The message is `Cardholder bank linking is not available yet`. - `503` with no `code`: the bank data provider is temporarily unavailable. Send the request again later.  A body that breaks the field formats (for example an empty `accountTypes` or a lower-case `countryCode`) answers `400` with message `Bad Request` and an `errors` list naming each field, and no `code`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankLinkCreateParams = {"id":"enrollment_abc123","subaccountId":"50cced63-ee4e-4ff7-a469-aaa989f220f2"}; // \Astrada\Banking\Model\BankLinkCreateParams | Bank link creation request

try {
    $result = $apiInstance->createBankLink($bankLinkCreateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->createBankLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankLinkCreateParams** | [**\Astrada\Banking\Model\BankLinkCreateParams**](../Model/BankLinkCreateParams.md)| Bank link creation request | |

### Return type

[**\Astrada\Banking\Model\BankLink**](../Model/BankLink.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `deleteBankLink()`

```php
deleteBankLink($bankLinkId)
```

Needs banking:admin: Delete bank link

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Deletes a bank link and all associated resources, including the bank subscription, bank accounts, and bank transactions.  Cards are not deleted. A `bank-feed` subscription created at completion is deactivated; a card enrolled by its number only loses its bank account. Each still-active account sends `bankaccount.state_changed`, and each changed subscription sends `cardsubscription.updated`.  **Note:** This action is irreversible and will revoke access to the connected financial institution.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankLinkId = enrollment_792dcb7d; // string | The client-provided identifier of the bank link.

try {
    $apiInstance->deleteBankLink($bankLinkId);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->deleteBankLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankLinkId** | **string**| The client-provided identifier of the bank link. | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/problem+json`, `application/json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getBankLink()`

```php
getBankLink($bankLinkId): \Astrada\Banking\Model\BankLink
```

Retrieve bank link

Returns detailed information about a specific bank link by its identifier.  If the bank link is in `pending` state and the hosted link URL has expired, this endpoint will automatically refresh the URL and return the updated link.  Once the user has finished the hosted flow, a read of the link answers `completed`: the link completes without a `PATCH` from you.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankLinkId = enrollment_792dcb7d; // string | The client-provided identifier of the bank link.

try {
    $result = $apiInstance->getBankLink($bankLinkId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->getBankLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankLinkId** | **string**| The client-provided identifier of the bank link. | |

### Return type

[**\Astrada\Banking\Model\BankLink**](../Model/BankLink.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listBankLinks()`

```php
listBankLinks($subaccountId, $state, $limit, $cursor): \Astrada\Banking\Model\BankLinkList
```

List bank links

Returns a list of bank links under the account.  By default, `GET /bank-links` returns bank links ordered by the latest `createdAt`.  This endpoint supports cursor-based pagination.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$state = completed; // string | Filter bank links by state
$limit = 250; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listBankLinks($subaccountId, $state, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->listBankLinks: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | [optional] |
| **state** | **string**| Filter bank links by state | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 250] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Banking\Model\BankLinkList**](../Model/BankLinkList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `syncBankLink()`

```php
syncBankLink($bankLinkId, $bankLinkSyncParams): \Astrada\Banking\Model\BankLinkSyncResult
```

Needs banking:admin: Sync bank link

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Triggers a manual sync of transactions for the bank link's associated subscription. This fetches the latest transactions from the financial institution.  Transaction syncs also occur automatically via provider webhooks and scheduled jobs. Use this endpoint to force an immediate sync when needed.  While another sync of the same connection is running, this call answers `200` and syncs nothing; send it again shortly. When the bank is temporarily unavailable it answers `503`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankLinkId = enrollment_792dcb7d; // string | The client-provided identifier of the bank link.
$bankLinkSyncParams = {"webhooks":["banktransaction.created"],"force":false}; // \Astrada\Banking\Model\BankLinkSyncParams | Optional sync configuration

try {
    $result = $apiInstance->syncBankLink($bankLinkId, $bankLinkSyncParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->syncBankLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankLinkId** | **string**| The client-provided identifier of the bank link. | |
| **bankLinkSyncParams** | [**\Astrada\Banking\Model\BankLinkSyncParams**](../Model/BankLinkSyncParams.md)| Optional sync configuration | [optional] |

### Return type

[**\Astrada\Banking\Model\BankLinkSyncResult**](../Model/BankLinkSyncResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateBankLink()`

```php
updateBankLink($bankLinkId, $bankLinkUpdateParams): \Astrada\Banking\Model\BankLink
```

Complete bank link

Completes a bank link enrollment, transitioning it from `pending` to `completed` state. The request body must contain `state: \"completed\"`.  When a bank link is completed, the system exchanges the enrollment credentials with the provider, creates a bank subscription (connection), and discovers the associated bank accounts.  A link that is no longer `pending` answers `409`; read it with `GET /bank-links/{bankLinkId}`. A `409` with `code: BANK_LINK_COMPLETION_IN_FLIGHT` means another completion of the same link is still running: retry the request shortly.  If the person signed in at a bank this link does not allow (for example a bank other than American Express on an `amex_only` link), the answer is `200` with `state: pending` and `lastRejection`, and the same hosted link can be completed again.  The PATCH response echoes the bank link record only. The discovered `bankAccounts` (with each account's `cardIds` and any minted `cards`) are returned by `GET /bank-links/{bankLinkId}`, not by this PATCH.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankLinksApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankLinkId = enrollment_792dcb7d; // string | The client-provided identifier of the bank link.
$bankLinkUpdateParams = {"state":"completed"}; // \Astrada\Banking\Model\BankLinkUpdateParams | Bank link completion request

try {
    $result = $apiInstance->updateBankLink($bankLinkId, $bankLinkUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankLinksApi->updateBankLink: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankLinkId** | **string**| The client-provided identifier of the bank link. | |
| **bankLinkUpdateParams** | [**\Astrada\Banking\Model\BankLinkUpdateParams**](../Model/BankLinkUpdateParams.md)| Bank link completion request | |

### Return type

[**\Astrada\Banking\Model\BankLink**](../Model/BankLink.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
