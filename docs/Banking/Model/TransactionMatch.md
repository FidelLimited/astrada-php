# # TransactionMatch

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Banking\Model\TransactionMatchLinks**](TransactionMatchLinks.md) |  |
**id** | **string** | The unique identifier of the transaction match. |
**accountId** | **string** | The unique identifier of the account that owns this match. |
**subaccountId** | **string** | The unique identifier of the subaccount associated with this match. |
**cardTransactionId** | **string** | The identifier of the matched card transaction message (the message the bank posting was matched against, for example the authorization). It is the &#x60;id&#x60; carried by &#x60;transactionmessage.created&#x60; and appears in &#x60;_embedded.messages[].id&#x60; on the unified transaction; it is not the unified transaction&#39;s own &#x60;id&#x60;. |
**bankTransactionId** | **string** | The unique identifier of the matched bank transaction. |
**confidence** | **string** | The confidence level of the match. - &#x60;HIGH&#x60;: Score &gt;&#x3D; 0.70 - &#x60;MEDIUM&#x60;: Score &gt;&#x3D; 0.50 - &#x60;LOW&#x60;: Score &gt;&#x3D; 0.20. Matches below &#x60;MEDIUM&#x60; have not been kept since June 2026. |
**score** | **float** | The numeric match score between 0 and 1, representing how closely the bank and card transactions match. |
**cardTransaction** | [**\Astrada\Banking\Model\TransactionMatchCardTransaction**](TransactionMatchCardTransaction.md) |  |
**bankTransaction** | [**\Astrada\Banking\Model\TransactionMatchBankTransaction**](TransactionMatchBankTransaction.md) |  |
**reasons** | [**\Astrada\Banking\Model\TransactionMatchReason[]**](TransactionMatchReason.md) | Breakdown of the scoring factors that contributed to the match score. |
**createdAt** | **\DateTime** | Date and time when this match was created, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
