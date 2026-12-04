# # SubaccountUpdateParams

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**configurations** | [**\Astrada\Model\CreateSubaccountConfigurations**](CreateSubaccountConfigurations.md) |  | [optional]
**name** | **string** |  | [optional]
**verificationPolicy** | [**\Astrada\Model\VerificationPolicy**](VerificationPolicy.md) | Set or clear fields of the subaccount&#39;s card verification policy. Fields you send replace those fields and fields you leave out keep their value; the policy as a whole cannot be sent as &#x60;null&#x60;. Customers may set any level above LOW (MEDIUM, HIGH, HIGHEST), send a null level to clear the override, toggle the &#x60;sandbox&#x60; test flag, and set &#x60;failedAttemptLockout&#x60;. LOW is internal-only and is rejected on this endpoint. | [optional]
**enrollmentPolicy** | [**\Astrada\Model\CustomerEnrollmentPolicy**](CustomerEnrollmentPolicy.md) |  | [optional]
**merchantEnrichmentEnabled** | **bool** | Turn merchant enrichment on or off for this subaccount. Turning it on works only when Astrada has turned it on for your account (on request); otherwise the request is refused. Turning it off always works. Leave it out to keep the current value. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
