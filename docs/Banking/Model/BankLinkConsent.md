# # BankLinkConsent

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**channel** | **string** | Always &#x60;sdk-unified&#x60;. |
**textVersionId** | **string** | The id of the bank-connect consent text the SDK showed, such as &#x60;sdk-unified:bank-consent.plaid.bank.en@v1&#x60;. | [optional]
**textHash** | **string** | &#x60;sha256:&#x60; and the lowercase hex SHA-256 of the text named by &#x60;textVersionId&#x60;, compared with the registered text when sent. | [optional]
**customerTermsVersionId** | **string** | The id of the Astrada terms text the SDK showed. | [optional]
**customerTermsHash** | **string** | &#x60;sha256:&#x60; and the lowercase hex SHA-256 of the terms text named by &#x60;customerTermsVersionId&#x60;. | [optional]
**sdkVersion** | **string** | The SDK release that collected the consent. | [optional]
**variables** | **array<string,string>** | &#x60;companyName&#x60; and &#x60;providerName&#x60;, as the screen showed them. For a Plaid link, Astrada adds &#x60;plaidLinkSessionId&#x60; when it relays the record. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
