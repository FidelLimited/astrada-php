# # BankTransactionWebhooksResult

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**message** | **string** | Human-readable summary of the operation. |
**emitted** | **int** | Number of webhook events emitted. |
**resent** | **int** | Number of webhooks resent. |
**matched** | **int** | Number of transactions that were matched. |
**skipped** | **int** | Number of transactions that were skipped. |
**failed** | [**\Astrada\Banking\Model\BankTransactionWebhookFailure[]**](BankTransactionWebhookFailure.md) | Transactions that failed to process. |
**dispatched** | **int** | Number of standalone bank-only emissions dispatched for still-unmatched transactions. Only present when &#x60;dispatchUnmatched&#x60; was requested (and on service versions that support the flag). | [optional]
**dispatchError** | **string** | Present when the standalone dispatch step failed after a successful re-match; the matching results above still stand. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
