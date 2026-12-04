# # BankTransaction

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Banking\Model\BankTransactionLinks**](BankTransactionLinks.md) |  |
**id** | **string** | The unique identifier of the bank transaction. |
**accountId** | **string** | The unique identifier of the account that owns this transaction. |
**subaccountId** | **string** | The unique identifier of the subaccount associated with this transaction. |
**bankAccountId** | **string** | The unique identifier of the bank account this transaction belongs to. |
**cardId** | **string** | The card whose card transaction this bank transaction is matched to. Stamped when a match is persisted and cleared if a later forced rematch supersedes that match, so it is only ever non-null alongside &#x60;matchId&#x60;. Null while unmatched, including on accounts with linked cards: linking alone never attributes individual bank transactions. |
**matchId** | **string** | The identifier of the transaction match, if this bank transaction has been matched to a card transaction. |
**date** | **\DateTime** | The date the transaction was posted, in YYYY-MM-DD format. |
**amount** | **float** | The transaction amount, always positive (&#x60;transactionType&#x60; gives the direction). A decimal amount in the currency&#39;s main unit (for example &#x60;45.00&#x60; USD), not cents. |
**currency** | **string** | The currency of the transaction following ISO 4217 format. |
**description** | **string** | The transaction description provided by the financial institution. |
**merchantName** | **string** | The name of the merchant. |
**category** | **string[]** | The transaction categories assigned by the provider. |
**transactionType** | **string** | The type of transaction. - &#x60;debit&#x60;: Money sent (outflow). - &#x60;credit&#x60;: Money received (inflow). |
**source** | **string** | The source of this transaction. - &#x60;PLAID&#x60;: Synced from a connected financial institution via Plaid. - &#x60;UPLOAD&#x60;: Imported from a manually uploaded bank statement. - &#x60;MASTERCARD_US&#x60;: Synced from a connected financial institution via Mastercard Open Finance US. Sandbox only. - &#x60;MASTERCARD_EU&#x60;: Synced from a connected financial institution via Mastercard Open Finance Europe. Sandbox only. |
**status** | **string** | The lifecycle stage of the bank movement, derived from its match pointer and settlement state. - &#x60;posted&#x60;: Synced, not yet matched. - &#x60;matched&#x60;: Paired to a card transaction without an early settlement of its own (e.g. connector off, or a below-HIGH match): the movement is represented by the card transaction&#39;s network settlement, and any standalone it previously emitted is netted to zero. - &#x60;settled&#x60;: A bank-only movement settled standalone on the unified feed. - &#x60;early_cleared&#x60;: A matched movement settled its card transaction early. - &#x60;superseded&#x60;: A previously bank-only movement was retracted or corrected. |
**settlement** | [**\Astrada\Banking\Model\BankTransactionSettlement**](BankTransactionSettlement.md) |  |
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
