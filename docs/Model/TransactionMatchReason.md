# # TransactionMatchReason

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**type** | **string** | The matching factor type. | [optional]
**score** | **float** | The individual score for this factor. | [optional]
**cardValue** | **mixed** | A number for &#x60;Amount&#x60; and &#x60;PreAuth&#x60; (the absolute amount), a string for &#x60;Date&#x60;, &#x60;Merchant&#x60; and &#x60;ReferenceId&#x60;; null when that side had no value. | [optional]
**bankValue** | **mixed** | A number for &#x60;Amount&#x60; and &#x60;PreAuth&#x60; (the absolute amount), a string for &#x60;Date&#x60;, &#x60;Merchant&#x60; and &#x60;ReferenceId&#x60;; null when that side had no value. | [optional]
**diff** | **float** | The numeric difference between the card and bank values. | [optional]
**message** | **string** | Human-readable explanation of the score for this factor. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
