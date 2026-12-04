# # CardVerificationLinks

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**self** | [**\Astrada\Model\Link**](Link.md) | The link to this verification resource. |
**steps** | [**\Astrada\Model\Link**](Link.md) | The link to this verification&#39;s steps (&#x60;/card-verifications/3ds/{verificationId}/steps&#x60;). |
**currentStep** | [**\Astrada\Model\Link**](Link.md) | The link to the step the client should execute next. Absent once the verification reaches a terminal &#x60;state&#x60; (&#x60;completed&#x60; or &#x60;failed&#x60;). | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
