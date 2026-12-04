# # NetworkBulkEnrollmentSummary

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\NetworkBulkEnrollmentSummaryLinks**](NetworkBulkEnrollmentSummaryLinks.md) |  |
**alreadyOpen** | **bool** | Always &#x60;true&#x60;. Tells this summary apart from the full enrollment. |
**id** | **string** | The unique identifier of the open kickoff. |
**subaccountId** | **string** | The subaccount of the open kickoff, the same as the request&#39;s. |
**network** | **string** | The network of the open kickoff, the same as the request&#39;s. |
**state** | **string** | The open kickoff&#39;s state. &#x60;requested&#x60;: it was created less than 90 days ago and no feed has been registered against it yet. &#x60;feed-created&#x60;: a feed was registered against it and that feed is live. |
**networkBulkFeedId** | **string** | The live feed registered against the open kickoff. &#x60;null&#x60; while the kickoff is &#x60;requested&#x60;. |
**requestId** | **string** | The &#x60;requestId&#x60; this request sent, or &#x60;null&#x60; when it sent none. It is never the &#x60;requestId&#x60; the open kickoff was stored under. |
**createdAt** | **\DateTime** | When the open kickoff was created, in UTC, following ISO 8601 format. Its 90-day window counts from this time. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
