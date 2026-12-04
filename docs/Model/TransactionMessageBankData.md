# # TransactionMessageBankData

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**provider** | **string** | Open banking provider that observed the bank transaction. &#x60;mastercard-open-finance&#x60; appears once the Mastercard rail is enabled for the subaccount; the payload shape is identical across providers. |
**bankTransactionId** | **string** | The bank transaction entity id; the canonical, lifecycle-stable join key across every bank-data surface. |
**personalFinanceCategory** | [**\Astrada\Model\TransactionMessageBankDataPersonalFinanceCategory**](TransactionMessageBankDataPersonalFinanceCategory.md) |  | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
