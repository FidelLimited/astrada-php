# # TransactionMatchCreatedWebhookPayload

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**matchId** | **string** | The match id, the &#x60;id&#x60; of &#x60;GET /transaction-matches/{subaccountId}/{matchId}&#x60;. |
**confidence** | **string** |  |
**score** | **float** |  |
**cardTransaction** | [**\Astrada\Model\TransactionMatchCreatedWebhookPayloadCardTransaction**](TransactionMatchCreatedWebhookPayloadCardTransaction.md) |  |
**reasons** | [**\Astrada\Model\TransactionMatchReason[]**](TransactionMatchReason.md) |  |
**matches** | [**\Astrada\Model\TransactionMatchCreatedWebhookPayloadMatch[]**](TransactionMatchCreatedWebhookPayloadMatch.md) | The matched bank transaction. One entry today. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
