# # CardholderCorporateLegalEntity

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The network&#39;s identifier for the legal entity, an opaque string. Present only when the network supplies one: Visa VCF always does; Mastercard SmartData and American Express never do. Absent otherwise, never null. Filter by &#x60;legalEntityName&#x60; when it is absent. | [optional]
**name** | **string** | The legal entity&#39;s name as provided by the card network: the hierarchy node&#39;s description for Visa VCF, the corporation&#39;s registered name for Mastercard SmartData, and the legal company name for American Express. Present only when the network supplies a name; absent otherwise, never null. Visa VCF, Mastercard SmartData and American Express currently always send it: when they have no name for the card, &#x60;legalEntity&#x60; is omitted entirely. Filter by &#x60;legalEntityId&#x60; when it is absent. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
