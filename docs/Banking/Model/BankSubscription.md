# # BankSubscription

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The unique identifier of the bank subscription. |
**accountId** | **string** | The unique identifier of the account that owns this subscription. |
**subaccountId** | **string** | The unique identifier of the subaccount associated with this subscription. |
**connectionId** | **string** | The provider&#39;s unique connection identifier (e.g. Plaid item ID). |
**provider** | **string** | The banking data provider for this subscription. - &#x60;PLAID&#x60;: Connected through Plaid. - &#x60;MASTERCARD_US&#x60;: Connected through Mastercard Open Finance US. Sandbox only. - &#x60;MASTERCARD_EU&#x60;: Connected through Mastercard Open Finance Europe. Sandbox only. |
**institutionName** | **string** | The name of the connected financial institution. |
**state** | **string** | Current state of the subscription. - &#x60;active&#x60;: The connection is functioning normally. - &#x60;error&#x60;: The connection has encountered an error. - &#x60;auth_required&#x60;: The connection requires user re-authentication. - &#x60;disconnected&#x60;: The connection has been disconnected. |
**webhook** | [**\Astrada\Banking\Model\BankSubscriptionWebhook**](BankSubscriptionWebhook.md) |  |
**syncCursor** | **string** | The current transaction sync cursor for this subscription. |
**lastSyncedAt** | **\DateTime** | Last successful sync of this connection, in UTC, following ISO 8601 format. Null until the first sync. | [optional]
**authErrorFirstSeenAt** | **\DateTime** | When a sync first found that the bank needs the user to sign in again, in UTC, following ISO 8601 format. Null when no such error is open. | [optional]
**institutionLastCheckedAt** | **\DateTime** | When the bank data provider last reached the bank for this connection, in UTC, following ISO 8601 format. Null when the provider gives no such time. | [optional]
**institutionLastFailedAt** | **\DateTime** | When the bank data provider last failed to reach the bank for this connection, in UTC, following ISO 8601 format. Null when the provider gives no such time. | [optional]
**institutionHealth** | [**\Astrada\Banking\Model\BankSubscriptionInstitutionHealth**](BankSubscriptionInstitutionHealth.md) |  | [optional]
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
