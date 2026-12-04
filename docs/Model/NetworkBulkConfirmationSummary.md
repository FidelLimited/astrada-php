# # NetworkBulkConfirmationSummary

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**alreadyOpen** | **bool** | Always &#x60;true&#x60;. Tells this summary apart from the full confirmation. |
**id** | **string** | The unique identifier of the open confirmation request. |
**requestId** | **string** | The &#x60;requestId&#x60; this request sent. It is never the &#x60;requestId&#x60; the open request was stored under. |
**subaccountId** | **string** | The subaccount of the open request, the same as the request&#39;s. |
**network** | **string** | The network of the open request, the same as the request&#39;s. |
**state** | **string** | The state of the open request. &#x60;requested&#x60; is the only state for now. |
**createdAt** | **\DateTime** | When the open request was created, in UTC, following ISO 8601 format. Its 30-day window counts from this time. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
