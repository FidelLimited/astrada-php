# # NetworkBulkEnrollmentCreateParams

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**requestId** | **string** | Optional. Your idempotency key for this enrollment, unique per account. Repeating the request with a &#x60;requestId&#x60; that was already used returns the stored enrollment, whole and unchanged, with &#x60;200&#x60; instead of creating a second one with &#x60;201&#x60;. A request without a &#x60;requestId&#x60; is never a replay: it creates a new enrollment unless its program already has an open kickoff, which answers &#x60;200&#x60; with that kickoff&#39;s summary. | [optional]
**subaccountId** | **string** | The subaccount the card program enrolls into. Must belong to the calling account. |
**network** | **string** | The network of the card program. |
**bin** | **string** | The leading 6 to 11 digits of the card that opened the kickoff. |
**binInfo** | [**\Astrada\Model\NetworkBulkEnrollmentCreateParamsBinInfo**](NetworkBulkEnrollmentCreateParamsBinInfo.md) |  | [optional]
**company** | [**\Astrada\Model\NetworkBulkCompanyParams**](NetworkBulkCompanyParams.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkEnrollmentCreateParamsCardAdmin**](NetworkBulkEnrollmentCreateParamsCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContactParams**](NetworkBulkBankContactParams.md) |  | [optional]
**cardCountBand** | **string** | Optional. The estimated number of cards in the program, as a band. An estimate helps the bank size the file. | [optional]
**cardCount** | **int** | Optional. The estimated number of cards in the program. When sent, it decides the stored &#x60;cardCountBand&#x60;, even if &#x60;cardCountBand&#x60; is also sent. | [optional]
**outreach** | **string** | Who contacts the bank. &#x60;astrada&#x60;: Astrada reaches out to the bank, copying the company and the card admin. &#x60;self&#x60;: the company emails the bank itself and copies onboarding@astrada.co so Astrada can guide the setup. |
**consent** | [**\Astrada\Model\NetworkBulkEnrollmentCreateParamsConsent**](NetworkBulkEnrollmentCreateParamsConsent.md) |  |
**customerReferenceId** | **string** | Optional. Your own id for this enrollment, echoed back on the resource. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
