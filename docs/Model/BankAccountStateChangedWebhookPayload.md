# # BankAccountStateChangedWebhookPayload

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**bankAccountId** | **string** | The bank account whose state changed. |
**state** | **string** | The new state. |
**previousState** | **string** | The state before the change, as stored on the bank account. |
**reason** | **string** | Why the state changed, such as &#x60;consent_expiring&#x60;. New values may be added. &#x60;null&#x60; when no reason applies. |
**expiresAt** | **\DateTime** | When the bank consent expires, when known; &#x60;null&#x60; otherwise. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
