# # BankLinkCompletedWebhookPayloadBankAccount

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The bank account id. |
**name** | **string** | The account name from the bank. |
**mask** | **string** | The last digits of the account number; for a &#x60;credit&#x60; account, the card&#39;s last 4. |
**type** | **string** | The normalized account type, such as &#x60;credit&#x60;. |
**cardIds** | **string[]** | Every card linked to the account at completion. Empty when there is none. |
**cards** | [**\Astrada\Model\BankLinkCompletedWebhookPayloadBankAccountCard[]**](BankLinkCompletedWebhookPayloadBankAccountCard.md) | The &#x60;bank-feed&#x60; cards created from the account at completion. Absent when none was created. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
