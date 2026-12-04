# # NetworkBulkConfirmationCreateResult

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The unique identifier of the open confirmation request. |
**requestId** | **string** | The &#x60;requestId&#x60; this request sent. It is never the &#x60;requestId&#x60; the open request was stored under. |
**subaccountId** | **string** | The subaccount of the open request, the same as the request&#39;s. |
**network** | **string** | The network of the open request, the same as the request&#39;s. |
**bin** | **string** | The first 8 digits of the card, exactly as submitted. |
**grade** | **string** | The bulk likelihood grade the client saw for this BIN, as sent on the create request. &#x60;unchecked&#x60; when the request had no grade because it could not be determined. |
**binInfo** | [**\Astrada\Model\NetworkBulkConfirmationBinInfo**](NetworkBulkConfirmationBinInfo.md) |  |
**company** | [**\Astrada\Model\NetworkBulkConfirmationCompany**](NetworkBulkConfirmationCompany.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkConfirmationCardAdmin**](NetworkBulkConfirmationCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContact**](NetworkBulkBankContact.md) |  |
**state** | **string** | The state of the open request. &#x60;requested&#x60; is the only state for now. |
**customerReferenceId** | **string** | An optional id passed by the customer to associate a context with the confirmation. &#x60;null&#x60; when not provided. |
**createdAt** | **\DateTime** | When the open request was created, in UTC, following ISO 8601 format. Its 30-day window counts from this time. |
**alreadyOpen** | **bool** | Always &#x60;true&#x60;. Tells this summary apart from the full confirmation. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
