# Astrada\TransactionsApi

All URIs are relative to https://api.astrada.co, except if the operation defines another base path.

| Method | HTTP request | Description |
| ------------- | ------------- | ------------- |
| [**getTransaction()**](TransactionsApi.md#getTransaction) | **GET** /transactions/{transactionId} | Retrieve transaction |
| [**listTransactions()**](TransactionsApi.md#listTransactions) | **GET** /transactions | List transactions |


## `getTransaction()`

```php
getTransaction($transactionId, $expand): \Astrada\Model\Transaction
```

Retrieve transaction

Returns a transaction by its unique identifier, including details about the transaction's state and relevant transactional data.  Add `expand` to embed related resources under `_embedded` in the same response, for example `expand=cardSubscription,card,cardholder`. Each embedded resource is the exact body its own endpoint serves, shows its current values (not those at the time of the transaction) except `cardholder.corporate`, which is resolved as of the transaction's date (see the `expand` parameter), and requires that endpoint's scope: `card-subscriptions:read` for `cardSubscription`, `cards:read` for `card`, `cardholder:read` for `cardholder`.  For the company and legal entity a card belonged to when the transaction happened, use `expand=cardholder` and read `cardholder.corporate.id` and `cardholder.corporate.legalEntity`. They are the values in effect on the transaction's `transactionOccurrenceDate` (through the end of that UTC day), or at the transaction's `createdAt` when that is null, so a card that later moved to another company or legal entity keeps its historical attribution on past transactions. Transactions themselves do not carry a company identifier.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\TransactionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$transactionId = 9340721f-bdce-4afa-bd9d-26cceb9d2176; // string
$expand = ["cardSubscription","card","cardholder"]; // string[] | Comma-separated list of related resources to embed on the transaction under `_embedded`, so one call returns the transaction together with its card subscription, card and cardholder instead of follow-up calls to `GET /card-subscriptions?cardId=`, `GET /cards/{cardId}` and `GET /cards/{cardId}/cardholder`.  - `cardSubscription` embeds the card subscription exactly as `GET /card-subscriptions/{subscriptionId}`   serves it (without its own `_embedded`) and requires the `card-subscriptions:read` scope. - `card` embeds the transaction's card exactly as `GET /cards/{cardId}` serves it (without its own   `_embedded`) and requires the `cards:read` scope. - `cardholder` embeds the card's cardholder as `GET /cards/{cardId}/cardholder` serves it, with one   difference: `corporate` is the cardholder's corporate as of the transaction (see below). Requires the   `cardholder:read` scope.  Each value is checked separately: a request asking to expand a resource its credentials cannot read is refused with `403`.  The embedded subscription is the card's subscription in the transaction's sub-account: the one from the transaction's network bulk feed when the transaction has a `networkBulkFeedId`, otherwise the card's current subscription, otherwise its most recent one.  `cardSubscription` and `card` show their **current** values, not the values they had when the transaction happened. So does the cardholder, except for `cardholder.corporate`: its `id`, `employeeId`, `alternativeEmployeeId` and `legalEntity` are the values in effect on the transaction's `transactionOccurrenceDate` (through the end of that UTC day), or at the transaction's `createdAt` when `transactionOccurrenceDate` is null. A card that moved to another company or legal entity after the transaction therefore still shows the one it belonged to at the time. `firstName`, `lastName`, `email`, `postalCode`, `corporate.networkToken`, `createdAt` and `updatedAt` are the cardholder's current values. Changes are dated by when Astrada received them from the card network or through the API. For a transaction dated before Astrada started recording the card's corporate history, the earliest recorded values are returned instead. Either way, a value that was not set in the values returned is null, or for `legalEntity` absent.  A key is present only when it was requested and the related resource exists, and it is never null. A transaction with no card (`cardId` is null, for example a bank-sourced transaction with no linked card) has no `cardSubscription`, `card` or `cardholder`. A card without cardholder data has no `cardholder`. A card that `GET /cards/{cardId}` no longer returns (it responds `404`, for example because all of its card subscriptions were deleted) is not embedded: both `card` and `cardholder` are absent. `_links` are unchanged. Without `expand`, `_embedded` is absent. Whether `cardholder` is embedded is decided on the card and cardholder as they are now, not as of the transaction's date.  Send one comma-separated value (`expand=cardSubscription,card,cardholder`). A repeated `expand` key, an empty value or an unknown value is refused with `400`.

try {
    $result = $apiInstance->getTransaction($transactionId, $expand);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionsApi->getTransaction: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **transactionId** | **string**|  | |
| **expand** | [**string[]**](../Model/string.md)| Comma-separated list of related resources to embed on the transaction under &#x60;_embedded&#x60;, so one call returns the transaction together with its card subscription, card and cardholder instead of follow-up calls to &#x60;GET /card-subscriptions?cardId&#x3D;&#x60;, &#x60;GET /cards/{cardId}&#x60; and &#x60;GET /cards/{cardId}/cardholder&#x60;.  - &#x60;cardSubscription&#x60; embeds the card subscription exactly as &#x60;GET /card-subscriptions/{subscriptionId}&#x60;   serves it (without its own &#x60;_embedded&#x60;) and requires the &#x60;card-subscriptions:read&#x60; scope. - &#x60;card&#x60; embeds the transaction&#39;s card exactly as &#x60;GET /cards/{cardId}&#x60; serves it (without its own   &#x60;_embedded&#x60;) and requires the &#x60;cards:read&#x60; scope. - &#x60;cardholder&#x60; embeds the card&#39;s cardholder as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it, with one   difference: &#x60;corporate&#x60; is the cardholder&#39;s corporate as of the transaction (see below). Requires the   &#x60;cardholder:read&#x60; scope.  Each value is checked separately: a request asking to expand a resource its credentials cannot read is refused with &#x60;403&#x60;.  The embedded subscription is the card&#39;s subscription in the transaction&#39;s sub-account: the one from the transaction&#39;s network bulk feed when the transaction has a &#x60;networkBulkFeedId&#x60;, otherwise the card&#39;s current subscription, otherwise its most recent one.  &#x60;cardSubscription&#x60; and &#x60;card&#x60; show their **current** values, not the values they had when the transaction happened. So does the cardholder, except for &#x60;cardholder.corporate&#x60;: its &#x60;id&#x60;, &#x60;employeeId&#x60;, &#x60;alternativeEmployeeId&#x60; and &#x60;legalEntity&#x60; are the values in effect on the transaction&#39;s &#x60;transactionOccurrenceDate&#x60; (through the end of that UTC day), or at the transaction&#39;s &#x60;createdAt&#x60; when &#x60;transactionOccurrenceDate&#x60; is null. A card that moved to another company or legal entity after the transaction therefore still shows the one it belonged to at the time. &#x60;firstName&#x60;, &#x60;lastName&#x60;, &#x60;email&#x60;, &#x60;postalCode&#x60;, &#x60;corporate.networkToken&#x60;, &#x60;createdAt&#x60; and &#x60;updatedAt&#x60; are the cardholder&#39;s current values. Changes are dated by when Astrada received them from the card network or through the API. For a transaction dated before Astrada started recording the card&#39;s corporate history, the earliest recorded values are returned instead. Either way, a value that was not set in the values returned is null, or for &#x60;legalEntity&#x60; absent.  A key is present only when it was requested and the related resource exists, and it is never null. A transaction with no card (&#x60;cardId&#x60; is null, for example a bank-sourced transaction with no linked card) has no &#x60;cardSubscription&#x60;, &#x60;card&#x60; or &#x60;cardholder&#x60;. A card without cardholder data has no &#x60;cardholder&#x60;. A card that &#x60;GET /cards/{cardId}&#x60; no longer returns (it responds &#x60;404&#x60;, for example because all of its card subscriptions were deleted) is not embedded: both &#x60;card&#x60; and &#x60;cardholder&#x60; are absent. &#x60;_links&#x60; are unchanged. Without &#x60;expand&#x60;, &#x60;_embedded&#x60; is absent. Whether &#x60;cardholder&#x60; is embedded is decided on the card and cardholder as they are now, not as of the transaction&#39;s date.  Send one comma-separated value (&#x60;expand&#x3D;cardSubscription,card,cardholder&#x60;). A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |

### Return type

[**\Astrada\Model\Transaction**](../Model/Transaction.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)

## `listTransactions()`

```php
listTransactions($transactionMessageId, $subaccountId, $cursor, $cardId, $networkBulkFeedId, $companyId, $legalEntityId, $legalEntityName, $limit, $order, $expand): \Astrada\Model\TransactionList
```

List transactions

Returns a list of all transactions under the account.  By default, `GET /transactions` returns transactions ordered by the latest `createdAt`. You can combine the different filters as documented.  This endpoint supports [cursor-based pagination](https://docs.astrada.co/reference/pagination).  Add `expand` to embed each transaction's related resources under `_embedded` in the same response, for example `expand=cardSubscription,card,cardholder`. Each embedded resource is the exact body its own endpoint serves, shows its current values (not those at the time of the transaction) except `cardholder.corporate`, which is resolved as of the transaction's date (see the `expand` parameter), and requires that endpoint's scope: `card-subscriptions:read` for `cardSubscription`, `cards:read` for `card`, `cardholder:read` for `cardholder`. Transactions without a given related resource simply omit that key. Pagination links preserve `expand`.  For the company and legal entity a card belonged to when the transaction happened, use `expand=cardholder` and read `cardholder.corporate.id` and `cardholder.corporate.legalEntity`. They are the values in effect on the transaction's `transactionOccurrenceDate` (through the end of that UTC day), or at the transaction's `createdAt` when that is null, so a card that later moved to another company or legal entity keeps its historical attribution on past transactions. Transactions themselves do not carry a company identifier.  To list the transactions of one company or legal entity, filter with `companyId`, `legalEntityId` or `legalEntityName`. They match the cardholder's `corporate.id`, `corporate.legalEntity.id` and `corporate.legalEntity.name` on the transaction date: the values `expand=cardholder` returns on each transaction, not the cardholder's current ones (see the [Glossary](https://docs.astrada.co/docs/glossary)). Each is an exact, case-sensitive match, so copy the value from a transaction's `expand=cardholder`. The filters use the same as-of resolution as `expand=cardholder`, including the earliest recorded values for a transaction dated before Astrada started recording the card's corporate history. A transaction whose card has no cardholder data, or whose card `GET /cards/{cardId}` no longer returns, does not match, just as `expand` embeds no `cardholder` for it. They combine with each other and with `transactionMessageId`, `cardId`, `subaccountId` and `networkBulkFeedId`: supplying more than one returns only the transactions matching **all** of them. The one exception: `cardId` and `networkBulkFeedId` cannot be sent together, and the request answers `400`. Transactions without a card never match. For example, this returns one legal entity's transactions on one feed:  `GET /transactions?networkBulkFeedId=<feed>&legalEntityId=<id>`  URL-encode the values. In `legalEntityName` a space is `%20` (or `+`), and a literal `+` is read as a space, so send a `+` in the name as `%2B`. Send each filter once. Leading and trailing spaces are ignored. A value that is empty or only spaces, or longer than 255 characters, is refused with `400`.  With any of these filters a page can hold fewer than `limit` transactions, even none, while `_links.next` is present. Keep following `_links.next` until it is absent.  These three filters read cardholder data, so they need the `cardholder:read` scope, like `expand=cardholder`. Without it the request returns `403`.

### Example

```php
<?php
require_once(__DIR__ . '/vendor/autoload.php');


// Configure OAuth2 access token for authorization: main-auth
$config = Astrada\Configuration::getDefaultConfiguration()->setAccessToken('YOUR_ACCESS_TOKEN');


$apiInstance = new Astrada\Api\TransactionsApi(
    // If you want use custom http client, pass your client which implements `GuzzleHttp\ClientInterface`.
    // This is optional, `GuzzleHttp\Client` will be used as default.
    new GuzzleHttp\Client(),
    $config
);
$transactionMessageId = 9a88aa0e-c1d3-4e70-b5e1-45ab64eb5aac; // string
$subaccountId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$cursor = ZXhhbXBsZQ==; // string | The cursor to use for pagination. Identifies your place on the list
$cardId = 8164683a-8d23-4421-9694-1a81fc9b9c37; // string
$networkBulkFeedId = 2fd4d402-b759-479c-87a6-58d85e345356; // string
$companyId = 10021528; // string | Only transactions whose card's cardholder had this company ID (`corporate.id`) on the transaction date (the value `expand=cardholder` returns on that transaction; the `expand` parameter defines the date), not the cardholder's current company. Exact, case-sensitive match. Requires the `cardholder:read` scope.
$legalEntityId = 1000001; // string | Only transactions whose card's cardholder belonged to this legal entity (`corporate.legalEntity.id`) on the transaction date (the value `expand=cardholder` returns on that transaction; the `expand` parameter defines the date), not the legal entity it belongs to now. Exact, case-sensitive match. Requires the `cardholder:read` scope.
$legalEntityName = Astrada Life; // string | Only transactions whose card's cardholder belonged to a legal entity with this name (`corporate.legalEntity.name`) on the transaction date (the value `expand=cardholder` returns on that transaction; the `expand` parameter defines the date), not the legal entity it belongs to now. Exact, case-sensitive match. URL-encode the value: a space is `%20` (or `+`), for example `legalEntityName=Astrada%20Life`. A literal `+` is read as a space, so send a `+` in the name as `%2B`. Requires the `cardholder:read` scope.
$limit = 100; // int | Maximum number of items to return
$order = desc; // string
$expand = ["cardSubscription","card","cardholder"]; // string[] | Comma-separated list of related resources to embed on the transaction under `_embedded`, so one call returns the transaction together with its card subscription, card and cardholder instead of follow-up calls to `GET /card-subscriptions?cardId=`, `GET /cards/{cardId}` and `GET /cards/{cardId}/cardholder`.  - `cardSubscription` embeds the card subscription exactly as `GET /card-subscriptions/{subscriptionId}`   serves it (without its own `_embedded`) and requires the `card-subscriptions:read` scope. - `card` embeds the transaction's card exactly as `GET /cards/{cardId}` serves it (without its own   `_embedded`) and requires the `cards:read` scope. - `cardholder` embeds the card's cardholder as `GET /cards/{cardId}/cardholder` serves it, with one   difference: `corporate` is the cardholder's corporate as of the transaction (see below). Requires the   `cardholder:read` scope.  Each value is checked separately: a request asking to expand a resource its credentials cannot read is refused with `403`.  The embedded subscription is the card's subscription in the transaction's sub-account: the one from the transaction's network bulk feed when the transaction has a `networkBulkFeedId`, otherwise the card's current subscription, otherwise its most recent one.  `cardSubscription` and `card` show their **current** values, not the values they had when the transaction happened. So does the cardholder, except for `cardholder.corporate`: its `id`, `employeeId`, `alternativeEmployeeId` and `legalEntity` are the values in effect on the transaction's `transactionOccurrenceDate` (through the end of that UTC day), or at the transaction's `createdAt` when `transactionOccurrenceDate` is null. A card that moved to another company or legal entity after the transaction therefore still shows the one it belonged to at the time. `firstName`, `lastName`, `email`, `postalCode`, `corporate.networkToken`, `createdAt` and `updatedAt` are the cardholder's current values. Changes are dated by when Astrada received them from the card network or through the API. For a transaction dated before Astrada started recording the card's corporate history, the earliest recorded values are returned instead. Either way, a value that was not set in the values returned is null, or for `legalEntity` absent.  A key is present only when it was requested and the related resource exists, and it is never null. A transaction with no card (`cardId` is null, for example a bank-sourced transaction with no linked card) has no `cardSubscription`, `card` or `cardholder`. A card without cardholder data has no `cardholder`. A card that `GET /cards/{cardId}` no longer returns (it responds `404`, for example because all of its card subscriptions were deleted) is not embedded: both `card` and `cardholder` are absent. `_links` are unchanged. Without `expand`, `_embedded` is absent. Whether `cardholder` is embedded is decided on the card and cardholder as they are now, not as of the transaction's date.  Send one comma-separated value (`expand=cardSubscription,card,cardholder`). A repeated `expand` key, an empty value or an unknown value is refused with `400`.

try {
    $result = $apiInstance->listTransactions($transactionMessageId, $subaccountId, $cursor, $cardId, $networkBulkFeedId, $companyId, $legalEntityId, $legalEntityName, $limit, $order, $expand);
    print_r($result);
} catch (Exception $e) {
    echo 'Exception when calling TransactionsApi->listTransactions: ', $e->getMessage(), PHP_EOL;
}
```

### Parameters

| Name | Type | Description  | Notes |
| ------------- | ------------- | ------------- | ------------- |
| **transactionMessageId** | **string**|  | [optional] |
| **subaccountId** | **string**|  | [optional] |
| **cursor** | **string**| The cursor to use for pagination. Identifies your place on the list | [optional] |
| **cardId** | **string**|  | [optional] |
| **networkBulkFeedId** | **string**|  | [optional] |
| **companyId** | **string**| Only transactions whose card&#39;s cardholder had this company ID (&#x60;corporate.id&#x60;) on the transaction date (the value &#x60;expand&#x3D;cardholder&#x60; returns on that transaction; the &#x60;expand&#x60; parameter defines the date), not the cardholder&#39;s current company. Exact, case-sensitive match. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **legalEntityId** | **string**| Only transactions whose card&#39;s cardholder belonged to this legal entity (&#x60;corporate.legalEntity.id&#x60;) on the transaction date (the value &#x60;expand&#x3D;cardholder&#x60; returns on that transaction; the &#x60;expand&#x60; parameter defines the date), not the legal entity it belongs to now. Exact, case-sensitive match. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **legalEntityName** | **string**| Only transactions whose card&#39;s cardholder belonged to a legal entity with this name (&#x60;corporate.legalEntity.name&#x60;) on the transaction date (the value &#x60;expand&#x3D;cardholder&#x60; returns on that transaction; the &#x60;expand&#x60; parameter defines the date), not the legal entity it belongs to now. Exact, case-sensitive match. URL-encode the value: a space is &#x60;%20&#x60; (or &#x60;+&#x60;), for example &#x60;legalEntityName&#x3D;Astrada%20Life&#x60;. A literal &#x60;+&#x60; is read as a space, so send a &#x60;+&#x60; in the name as &#x60;%2B&#x60;. Requires the &#x60;cardholder:read&#x60; scope. | [optional] |
| **limit** | **int**| Maximum number of items to return | [optional] [default to 100] |
| **order** | **string**|  | [optional] [default to &#39;desc&#39;] |
| **expand** | [**string[]**](../Model/string.md)| Comma-separated list of related resources to embed on the transaction under &#x60;_embedded&#x60;, so one call returns the transaction together with its card subscription, card and cardholder instead of follow-up calls to &#x60;GET /card-subscriptions?cardId&#x3D;&#x60;, &#x60;GET /cards/{cardId}&#x60; and &#x60;GET /cards/{cardId}/cardholder&#x60;.  - &#x60;cardSubscription&#x60; embeds the card subscription exactly as &#x60;GET /card-subscriptions/{subscriptionId}&#x60;   serves it (without its own &#x60;_embedded&#x60;) and requires the &#x60;card-subscriptions:read&#x60; scope. - &#x60;card&#x60; embeds the transaction&#39;s card exactly as &#x60;GET /cards/{cardId}&#x60; serves it (without its own   &#x60;_embedded&#x60;) and requires the &#x60;cards:read&#x60; scope. - &#x60;cardholder&#x60; embeds the card&#39;s cardholder as &#x60;GET /cards/{cardId}/cardholder&#x60; serves it, with one   difference: &#x60;corporate&#x60; is the cardholder&#39;s corporate as of the transaction (see below). Requires the   &#x60;cardholder:read&#x60; scope.  Each value is checked separately: a request asking to expand a resource its credentials cannot read is refused with &#x60;403&#x60;.  The embedded subscription is the card&#39;s subscription in the transaction&#39;s sub-account: the one from the transaction&#39;s network bulk feed when the transaction has a &#x60;networkBulkFeedId&#x60;, otherwise the card&#39;s current subscription, otherwise its most recent one.  &#x60;cardSubscription&#x60; and &#x60;card&#x60; show their **current** values, not the values they had when the transaction happened. So does the cardholder, except for &#x60;cardholder.corporate&#x60;: its &#x60;id&#x60;, &#x60;employeeId&#x60;, &#x60;alternativeEmployeeId&#x60; and &#x60;legalEntity&#x60; are the values in effect on the transaction&#39;s &#x60;transactionOccurrenceDate&#x60; (through the end of that UTC day), or at the transaction&#39;s &#x60;createdAt&#x60; when &#x60;transactionOccurrenceDate&#x60; is null. A card that moved to another company or legal entity after the transaction therefore still shows the one it belonged to at the time. &#x60;firstName&#x60;, &#x60;lastName&#x60;, &#x60;email&#x60;, &#x60;postalCode&#x60;, &#x60;corporate.networkToken&#x60;, &#x60;createdAt&#x60; and &#x60;updatedAt&#x60; are the cardholder&#39;s current values. Changes are dated by when Astrada received them from the card network or through the API. For a transaction dated before Astrada started recording the card&#39;s corporate history, the earliest recorded values are returned instead. Either way, a value that was not set in the values returned is null, or for &#x60;legalEntity&#x60; absent.  A key is present only when it was requested and the related resource exists, and it is never null. A transaction with no card (&#x60;cardId&#x60; is null, for example a bank-sourced transaction with no linked card) has no &#x60;cardSubscription&#x60;, &#x60;card&#x60; or &#x60;cardholder&#x60;. A card without cardholder data has no &#x60;cardholder&#x60;. A card that &#x60;GET /cards/{cardId}&#x60; no longer returns (it responds &#x60;404&#x60;, for example because all of its card subscriptions were deleted) is not embedded: both &#x60;card&#x60; and &#x60;cardholder&#x60; are absent. &#x60;_links&#x60; are unchanged. Without &#x60;expand&#x60;, &#x60;_embedded&#x60; is absent. Whether &#x60;cardholder&#x60; is embedded is decided on the card and cardholder as they are now, not as of the transaction&#39;s date.  Send one comma-separated value (&#x60;expand&#x3D;cardSubscription,card,cardholder&#x60;). A repeated &#x60;expand&#x60; key, an empty value or an unknown value is refused with &#x60;400&#x60;. | [optional] |

### Return type

[**\Astrada\Model\TransactionList**](../Model/TransactionList.md)

### Authorization

[main-auth](../../README.md#main-auth)

### HTTP request headers

- **Content-Type**: Not defined
- **Accept**: `application/hal+json`, `application/problem+json`

[[Back to top]](#) [[Back to API list]](../../README.md#endpoints)
[[Back to Model list]](../../README.md#models)
[[Back to README]](../../README.md)
