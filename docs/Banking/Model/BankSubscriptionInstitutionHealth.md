# # BankSubscriptionInstitutionHealth

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**success** | **float** | The share of the provider&#39;s recent transaction updates for this bank that succeeded, from 0 to 1. | [optional]
**errorInstitution** | **float** | The share that failed because of the bank, from 0 to 1. | [optional]
**errorProvider** | **float** | The share that failed because of the provider, from 0 to 1. | [optional]
**refreshInterval** | **string** | Whether the provider is refreshing this bank on schedule (&#x60;NORMAL&#x60;), late (&#x60;DELAYED&#x60;) or not at all (&#x60;STOPPED&#x60;). | [optional]
**incidents** | [**\Astrada\Banking\Model\BankInstitutionIncident[]**](BankInstitutionIncident.md) | The provider&#39;s published outages and maintenance for this bank. | [optional]
**observedAt** | **\DateTime** | When Astrada read these figures, in UTC, following ISO 8601 format. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
