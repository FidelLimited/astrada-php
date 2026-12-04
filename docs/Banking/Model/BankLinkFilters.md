# # BankLinkFilters

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**accountTypes** | **string[]** | Account types selectable in the hosted session. | [optional]
**linkCustomizationName** | **string** | The Plaid Link customization this link asked for: the request&#39;s &#x60;filters.linkCustomizationName&#x60;, or else the bank-linking policy&#39;s &#x60;plaidLinkCustomizationName&#x60;. Absent when neither applies. When Plaid refused &#x60;amex_only&#x60; and the create was retried without it, this still reads &#x60;amex_only&#x60;, and the link&#39;s completion is still held to American Express institutions. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
