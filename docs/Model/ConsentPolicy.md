# # ConsentPolicy

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**allowedChannels** | **string[]** | The channels a consent may come from. A consent from any other channel fails with &#x60;consent_channel_not_allowed&#x60;. | [optional]
**mode** | **string** | &#x60;off&#x60; records nothing, &#x60;log&#x60; records without refusing, &#x60;enforce&#x60; refuses a missing or failing consent. What each mode answers: [When consent is required](https://docs.astrada.co/docs/direct-api-card-enrollment-integration#when-consent-is-required). | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
