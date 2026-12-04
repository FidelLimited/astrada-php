# # BankAccountCardsUpdate

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**cardIds** | **string[]** | The identifiers of cards to link to this bank account for transaction matching. Send an empty array to unlink all cards. Every card must be enrolled in the bank account&#39;s subaccount; a card being added from another subaccount answers &#x60;422&#x60; and nothing is saved. Cards already linked are not checked again. At most 100 ids. |
**backfill** | [**\Astrada\Banking\Model\BankAccountCardsUpdateBackfill**](BankAccountCardsUpdateBackfill.md) |  | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
