# # CardholderCorporateLegalEntity

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The network&#39;s identifier for the legal entity, an opaque string. Present only when the network supplies one (Visa VCF currently always does; Mastercard SmartData files usually carry none and American Express files never do); absent otherwise, never null. Filter by &#x60;legalEntityName&#x60; when it is absent. | [optional]
**name** | **string** | The legal entity&#39;s name as provided by the card network. Present only when the network supplies a name (Visa VCF and Mastercard SmartData currently always do; American Express sends the legal company name; when the file leaves it blank, &#x60;legalEntity&#x60; is omitted entirely); absent otherwise, never null. Filter by &#x60;legalEntityId&#x60; when it is absent. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
