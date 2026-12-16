# Astrada\Banking\BankAccountsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**backfillBankAccount()**](BankAccountsApi.md#backfillBankAccount) | **POST** /bank-accounts/{bankAccountId}/backfill | Needs banking:admin: Backfill bank account history |
| [**deleteBankAccount()**](BankAccountsApi.md#deleteBankAccount) | **DELETE** /bank-accounts/{bankAccountId} | Needs banking:admin: Delete bank account |
| [**getBankAccount()**](BankAccountsApi.md#getBankAccount) | **GET** /bank-accounts/{bankAccountId} | Retrieve bank account |
| [**linkEnrolledCards()**](BankAccountsApi.md#linkEnrolledCards) | **POST** /bank-accounts/link-enrolled-cards | Link enrolled cards to bank accounts (admin backfill) |
| [**listBankAccounts()**](BankAccountsApi.md#listBankAccounts) | **GET** /bank-accounts | List bank accounts |
| [**refreshBankAccount()**](BankAccountsApi.md#refreshBankAccount) | **POST** /bank-accounts/{bankAccountId}/refresh | Refresh bank account |
| [**refreshBankAccountTransactions()**](BankAccountsApi.md#refreshBankAccountTransactions) | **POST** /bank-accounts/{bankAccountId}/transactions/refresh | Needs banking:admin: Refresh transactions |
| [**runBankAccountMaintenance()**](BankAccountsApi.md#runBankAccountMaintenance) | **POST** /bank-accounts/maintenance | Needs banking:admin: Bank account maintenance for a subaccount |
| [**updateBankAccount()**](BankAccountsApi.md#updateBankAccount) | **PATCH** /bank-accounts/{bankAccountId} | Update bank account |


## `backfillBankAccount()`

```php
backfillBankAccount($bankAccountId, $bankAccountBackfillParams): \Astrada\Banking\Model\BankAccountBackfillResult
```

Needs banking:admin: Backfill bank account history

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Imports historical bank transactions for this account from the provider over a date range, then runs matching against the account's full current card set. Unlike the `backfill` object on `PATCH /bank-accounts/{bankAccountId}` (which imports history for cards being added in that same request), this endpoint recovers a date window without touching card links. Each imported bank transaction sends `banktransaction.created` and each new match `transaction.match.created`.  Requires a backing connection. Starting a backfill while another sync already holds the account's connection returns `409 Conflict`; retry shortly.  For Mastercard accounts at US banks (`provider: mastercard`, `countryCode: USA`), `loadHistoric: true` additionally asks the provider to generate deep history (up to 2 years) for this account before the import runs. This is a billable provider operation and generation is asynchronous on the provider side: if the immediate import returns few rows, re-run the same window without the flag once generation completes (typically within minutes). Providers without a deep-history operation reject the flag with `400 Bad Request`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string
$bankAccountBackfillParams = {"startDate":"2026-06-13","endDate":"2026-06-27"}; // \Astrada\Banking\Model\BankAccountBackfillParams | Date range to import. Both bounds are optional; send an empty object for the default window.

try {
    $result = $apiInstance->backfillBankAccount($bankAccountId, $bankAccountBackfillParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->backfillBankAccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |
| **bankAccountBackfillParams** | [**\Astrada\Banking\Model\BankAccountBackfillParams**](../Model/BankAccountBackfillParams.md)| Date range to import. Both bounds are optional; send an empty object for the default window. | |

### Return type

[**\Astrada\Banking\Model\BankAccountBackfillResult**](../Model/BankAccountBackfillResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `deleteBankAccount()`

```php
deleteBankAccount($bankAccountId)
```

Needs banking:admin: Delete bank account

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Deletes a bank account and all associated bank transactions, transaction matches, and card links.  Cards are not deleted. A `bank-feed` subscription created from this account is deactivated; a card enrolled by its number only loses its bank account. The account sends `bankaccount.state_changed` with reason `deleted`.  **Note:** This action is irreversible. Deleting the last account of a bank connection also removes the connection at the bank.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string

try {
    $apiInstance->deleteBankAccount($bankAccountId);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->deleteBankAccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |

### Return type

void (empty response body)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `getBankAccount()`

```php
getBankAccount($bankAccountId): \Astrada\Banking\Model\BankAccount
```

Retrieve bank account

Returns detailed information about a specific bank account by its identifier.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string

try {
    $result = $apiInstance->getBankAccount($bankAccountId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->getBankAccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankAccount**](../Model/BankAccount.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `linkEnrolledCards()`

```php
linkEnrolledCards($bankAccountLinkCardsParams): \Astrada\Banking\Model\BankAccountLinkCardsResult
```

Link enrolled cards to bank accounts (admin backfill)

Admin backfill/retry for immediate mask-linking: matches the subaccount's ENROLLED cards against its credit bank accounts by mask (an enrolled card's last 4 digits) and links each exact match. The same exactly-one-or-skip rules as completion-time linking apply: a mask matching multiple cards, or multiple accounts claiming a mask, links nothing (the scheduled mask sweep retries this every few hours). Idempotent: already-linked pairs are skipped. Intended for onboarding backfills (cards enrolled before the bank link) and recovery after a transient directory failure at completion. Emits no webhook; linked cardIds appear on subsequent bank-account reads.  The body takes `subaccountId` only; any other field is a `400`. The admin actions (minting cards for cardless accounts, the cardholder backfill) are on `POST /bank-accounts/maintenance` at `banking:admin`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountLinkCardsParams = {"subaccountId":"f297d659-c13d-4219-aeaa-e10a845140a5"}; // \Astrada\Banking\Model\BankAccountLinkCardsParams

try {
    $result = $apiInstance->linkEnrolledCards($bankAccountLinkCardsParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->linkEnrolledCards: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountLinkCardsParams** | [**\Astrada\Banking\Model\BankAccountLinkCardsParams**](../Model/BankAccountLinkCardsParams.md)|  | |

### Return type

[**\Astrada\Banking\Model\BankAccountLinkCardsResult**](../Model/BankAccountLinkCardsResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listBankAccounts()`

```php
listBankAccounts($subaccountId, $state, $cardId, $limit, $cursor): \Astrada\Banking\Model\BankAccountList
```

List bank accounts

Returns a list of bank accounts under the account. Bank accounts are created automatically when a bank link enrollment is completed.  By default, `GET /bank-accounts` returns bank accounts ordered by the latest `createdAt`.  This endpoint supports cursor-based pagination.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$state = active; // string | Filter bank accounts by state
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$limit = 250; // int | Maximum number of items to return
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list

try {
    $result = $apiInstance->listBankAccounts($subaccountId, $state, $cardId, $limit, $cursor);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->listBankAccounts: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **subaccountId** | **string**|  | [optional] |
| **state** | **string**| Filter bank accounts by state | [optional] |
| **cardId** | **string**|  | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 250] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |

### Return type

[**\Astrada\Banking\Model\BankAccountList**](../Model/BankAccountList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `refreshBankAccount()`

```php
refreshBankAccount($bankAccountId): \Astrada\Banking\Model\BankAccountRefreshResult
```

Refresh bank account

Creates a new hosted link URL for the user to re-authenticate an account in `auth_required`. Any other state answers `400`. To ask the bank for new transactions, use `POST /bank-accounts/{bankAccountId}/transactions/refresh`.  When the bank data provider is temporarily unavailable it answers `503`; try again later.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string

try {
    $result = $apiInstance->refreshBankAccount($bankAccountId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->refreshBankAccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankAccountRefreshResult**](../Model/BankAccountRefreshResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `refreshBankAccountTransactions()`

```php
refreshBankAccountTransactions($bankAccountId): \Astrada\Banking\Model\BankAccountTransactionsRefreshResult
```

Needs banking:admin: Refresh transactions

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Asks the data provider to check this account's institution **now**, instead of waiting for its own schedule (typically one to four checks a day). The call returns once the check has run, usually within seconds but occasionally 30 seconds or more. It imports nothing itself: anything the check finds arrives through the normal update path within moments.  **Billable per successful call.** Use it at moments that matter, not on a timer. Returns `400 Bad Request` when the account has no backing connection, or when its provider or institution doesn't support an on-demand refresh (e.g. some card issuers), and `502 Bad Gateway` when the provider's check fails.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string

try {
    $result = $apiInstance->refreshBankAccountTransactions($bankAccountId);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->refreshBankAccountTransactions: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |

### Return type

[**\Astrada\Banking\Model\BankAccountTransactionsRefreshResult**](../Model/BankAccountTransactionsRefreshResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `runBankAccountMaintenance()`

```php
runBankAccountMaintenance($bankAccountMaintenanceParams): \Astrada\Banking\Model\BankAccountMaintenanceResult
```

Needs banking:admin: Bank account maintenance for a subaccount

Needs the `banking:admin` scope. If your API client does not have it, the API answers `403 Forbidden`; ask Astrada to enable it if you need this operation.  Admin maintenance over one subaccount. It first runs the same mask pass as `POST /bank-accounts/link-enrolled-cards`, then each action the request asks for. The actions create cards on the cards platform or rewrite stored rows, so this route needs `banking:admin`, while the mask pass alone stays on `link-enrolled-cards` at `banking:write`. The caller's account comes from its token: it can run maintenance on any subaccount of its own account, and a subaccount of another account simply matches nothing (an empty result, not a `403`).  Three optional actions, each off by default:  - `mint: true` runs the completion-time mint pass over the subaccount's credit bank accounts that a completed link left without a card (the same-last-4 American Express case), so each gains a bank-feed card. Idempotent: an account that already holds a minted card is skipped. - `backfillJunctionLast4: true` fills, for the subaccount's card links, the last 4 each link answers to where it is still unknown, from the cards directory. Idempotent. - `createCardholderCards: true` runs, now and for this subaccount only, what a scheduled job does every 30 minutes: it gives each cardholder behind a pooled American Express billing account (a supplementary card that is not its own Plaid account) a bank-feed card of their own, with the cardholder's name, so their transactions can be emitted on that card. It does nothing unless Astrada has switched the feature on for the subaccount; the switches are set by Astrada only, from inside the platform, and no request can set them. Idempotent: a cardholder who already has a card is never given another.  The actions run in the order above, after the mask pass. If the cards directory cannot be read, the mask pass links nothing and still returns `201`; each action then reads the directory again on its own and says so in its result (`directoryUnavailable`), or, for `mint` with accounts to screen, fails rather than mint unscreened. Any step that fails returns `400` and runs nothing after it (steps before it have done their work, and every step is idempotent, so the request can simply be repeated). Emits no webhook from banking; a card created here produces the cards platform's usual card-subscription events.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountMaintenanceParams = {"subaccountId":"f297d659-c13d-4219-aeaa-e10a845140a5"}; // \Astrada\Banking\Model\BankAccountMaintenanceParams

try {
    $result = $apiInstance->runBankAccountMaintenance($bankAccountMaintenanceParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->runBankAccountMaintenance: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountMaintenanceParams** | [**\Astrada\Banking\Model\BankAccountMaintenanceParams**](../Model/BankAccountMaintenanceParams.md)|  | |

### Return type

[**\Astrada\Banking\Model\BankAccountMaintenanceResult**](../Model/BankAccountMaintenanceResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `updateBankAccount()`

```php
updateBankAccount($bankAccountId, $bankAccountUpdateParams): \Astrada\Banking\Model\BankAccountUpdateResult
```

Update bank account

Updates a bank account. Requires both `banking:write` and `card-subscriptions:write`: changing the cards on a bank account can stop a card's bank data. Call it from your backend with your API client.  Card links are detected automatically: a scheduled sweep re-checks each cardless credit account every few hours and links an enrolled card whose last 4 digits match the account's mask, without any API call. This endpoint is the manual override: use it to pre-link a card immediately, correct an assignment, or import history.  Every card must be enrolled in the bank account's subaccount: a card being added from another subaccount answers `422` (`SUBACCOUNT_MISMATCH`) and nothing is saved. Cards already linked are not checked again. A card can only be linked to one bank account at a time; attempting to link a card that is already associated with another bank account will return a `409 Conflict` error.  A card that cannot take a bank-account link is also rejected with `409 Conflict` before any change is applied: one whose only enrollment is a bulk feed, or whose subscriptions are all in a dead, non-attachable state. The `message` names the card and says whether it is bulk-enrolled or has no live subscription. This body, like the \"already linked\" `409`, has no `code`. If the cards directory cannot be reached, a request that adds cards answers `503` (`CARDS_DIRECTORY_UNAVAILABLE`) and nothing is saved; a request that only removes cards goes through.  `cardIds` is a full replacement. Send `cardIds: []` to clear explicit links (the scheduled mask sweep can re-link a matching card on its next run).  Cards Astrada created for the individual cardholders of a pooled American Express billing account are managed by the platform: a `cardIds` list without them does not remove them (they leave when the card is deactivated or the account is disconnected or deleted). An enrolled card that was linked for one such cardholder can be removed here, and stays removed: it is not linked again automatically.  Optionally include a `backfill` object with `startDate` and/or `endDate` to trigger a backfill of historical bank transactions for the specified date range. An automatically detected link re-matches the account's already-synced unmatched transactions around the new card's activity on its own; IMPORTING bank history from before the link (pulling older transactions from the provider) still happens only through this endpoint's `backfill`.  The current card set is always readable at `GET /bank-accounts/{bankAccountId}` (`cardIds`), and `GET /bank-accounts?cardId=` finds the account a card is linked to.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Banking\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Banking\Api\BankAccountsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$bankAccountId = a1b2c3d4-e5f6-7890-abcd-ef1234567890; // string
$bankAccountUpdateParams = {"cardIds":["5dec2c49-0aa5-4683-a317-427eb5d115f3"]}; // \Astrada\Banking\Model\BankAccountUpdateParams | Bank account update request

try {
    $result = $apiInstance->updateBankAccount($bankAccountId, $bankAccountUpdateParams);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling BankAccountsApi->updateBankAccount: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **bankAccountId** | **string**|  | |
| **bankAccountUpdateParams** | [**\Astrada\Banking\Model\BankAccountUpdateParams**](../Model/BankAccountUpdateParams.md)| Bank account update request | |

### Return type

[**\Astrada\Banking\Model\BankAccountUpdateResult**](../Model/BankAccountUpdateResult.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: `application/json`
- **Accept**: `application/json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
