# # BankTransactionCreatedWebhookPayload

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The bank transaction id, the join key across the bank-data events and &#x60;GET /bank-transactions/{subaccountId}/{id}&#x60;. |
**bankAccountId** | **string** | The bank account the transaction belongs to. | [optional]
**bankAccountName** | **string** | The bank account&#39;s name, or &#x60;null&#x60;. |
**date** | **\DateTime** | The booking date (YYYY-MM-DD). |
**amount** | **float** | The amount, always positive. The direction is in &#x60;transactionType&#x60;. |
**currency** | **string** | ISO 4217 alpha-3 currency code. |
**description** | **string** | The bank&#39;s description of the transaction. |
**merchantName** | **string** |  |
**category** | **string** | The primary category, or &#x60;null&#x60;. |
**pending** | **bool** | Always &#x60;false&#x60;; pending bank transactions are not sent. |
**transactionType** | **string** |  |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
