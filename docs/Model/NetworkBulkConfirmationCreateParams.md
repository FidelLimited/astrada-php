# # NetworkBulkConfirmationCreateParams

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**requestId** | **string** | Your idempotency key for this confirmation, unique per account. Repeating the request with a &#x60;requestId&#x60; that was already used returns the stored confirmation, whole and unchanged, with &#x60;200&#x60; instead of creating a second one with &#x60;201&#x60;. A new &#x60;requestId&#x60; for a program that already has an open request answers &#x60;200&#x60; with that request&#39;s summary. |
**subaccountId** | **string** | The subaccount the card program belongs to. Must belong to the calling account; an unknown subaccount answers &#x60;400&#x60;. |
**network** | **string** | The network of the card program. |
**bin** | **string** | Exactly the first 8 digits of the card number. Never send the full card number. |
**grade** | **string** | The bulk likelihood grade your client saw for this BIN, as returned in &#x60;bulkLikelihood&#x60; by &#x60;POST /enrollment-methods&#x60;. Send it whenever that response had one. Leave it out (or send &#x60;unchecked&#x60;) only when the response had no &#x60;bulkLikelihood&#x60; because it could not be determined; the request is then stored as &#x60;unchecked&#x60;. | [optional]
**binInfo** | [**\Astrada\Model\NetworkBulkConfirmationCreateParamsBinInfo**](NetworkBulkConfirmationCreateParamsBinInfo.md) |  | [optional]
**company** | [**\Astrada\Model\NetworkBulkCompanyParams**](NetworkBulkCompanyParams.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkConfirmationCreateParamsCardAdmin**](NetworkBulkConfirmationCreateParamsCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContactParams**](NetworkBulkBankContactParams.md) |  | [optional]
**customerReferenceId** | **string** | Optional. Your own id for this confirmation, echoed back on the resource. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
