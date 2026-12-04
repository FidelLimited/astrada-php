# # BankLinkCreateParamsFilters

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**accountTypes** | **string[]** | Account types selectable during this hosted session. | [optional]
**linkCustomizationName** | **string** | Name of an allowlisted provider (Plaid) Link customization to apply to this hosted session, such as &#x60;amex_only&#x60; to surface an Amex-first institution list with a tailored headline for card-enrollment connections. Only &#x60;amex_only&#x60; is accepted; any other name is rejected with &#x60;400&#x60; (&#x60;INVALID_LINK_FILTERS&#x60;). A requested customization takes the place of the bank-linking policy&#39;s. Institution steering is by account-type filtering plus the customization&#39;s Dashboard configuration; the provider does not support hard institution pre-selection for hosted sessions.  With &#x60;amex_only&#x60; the link completes only at American Express: a sign-in at another institution leaves the link &#x60;pending&#x60; with &#x60;lastRejection&#x60;. Send &#x60;bin6&#x60; with it only when it starts with &#x60;3&#x60;: a link with another &#x60;bin6&#x60; is refused at American Express and cannot complete. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
