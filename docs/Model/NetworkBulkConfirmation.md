# # NetworkBulkConfirmation

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The unique identifier of this network bulk confirmation. |
**requestId** | **string** | The idempotency key sent on the create request, unique per account. |
**subaccountId** | **string** | The unique identifier of the subaccount the card program belongs to. |
**network** | **string** | The network of the card program. |
**bin** | **string** | The first 8 digits of the card, exactly as submitted. |
**grade** | **string** | The bulk likelihood grade the client saw for this BIN, as sent on the create request. &#x60;unchecked&#x60; when the request had no grade because it could not be determined. |
**binInfo** | [**\Astrada\Model\NetworkBulkConfirmationBinInfo**](NetworkBulkConfirmationBinInfo.md) |  |
**company** | [**\Astrada\Model\NetworkBulkConfirmationCompany**](NetworkBulkConfirmationCompany.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkConfirmationCardAdmin**](NetworkBulkConfirmationCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContact**](NetworkBulkBankContact.md) |  |
**state** | **string** | The state of the confirmation. &#x60;requested&#x60; is the only state for now. |
**customerReferenceId** | **string** | An optional id passed by the customer to associate a context with the confirmation. &#x60;null&#x60; when not provided. |
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
