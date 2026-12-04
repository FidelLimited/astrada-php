# # EnrollmentMethodsResultBinInfo

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**issuerName** | **string** | The issuing bank&#39;s name for this BIN. |
**issuerCountry** | **string** | The country of the issuing bank following ISO 3166-1 alpha-3, for example &#x60;USA&#x60;. Omitted when the reference data does not record it. | [optional]
**type** | **string** | The card type (e.g., COMMERCIAL, CORPORATE, CONSUMER, SMALL_BUSINESS). Omitted when the reference data does not classify the BIN. | [optional]
**fundingType** | **string** | The card funding type (e.g., prepaid, debit, credit). Omitted when the reference data does not classify the BIN. | [optional]
**cardCategory** | **string** | The card&#39;s classification, with the values of &#x60;cardCategory&#x60; on &#x60;GET /bin-lookup&#x60;. More specific than &#x60;type&#x60;, and set for many BINs where &#x60;type&#x60; is omitted. &#x60;UNKNOWN&#x60; means the card data does not classify the BIN. Omitted when there is no value. For Mastercard it is present only when the response falls back to stored card data. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
