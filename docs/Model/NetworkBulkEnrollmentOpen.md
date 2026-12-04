# # NetworkBulkEnrollmentOpen

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**open** | **bool** | Whether the program has an open kickoff, by the same rule &#x60;POST /network-bulk-enrollments&#x60; uses. |
**enrollmentId** | **string** | The open kickoff&#39;s identifier, the &#x60;id&#x60; that &#x60;POST /network-bulk-enrollments&#x60; answers with when it finds the same kickoff. Present only when &#x60;open&#x60; is &#x60;true&#x60;. | [optional]
**state** | **string** | The open kickoff&#39;s state. &#x60;requested&#x60;: it was created less than 90 days ago and no feed is registered yet. &#x60;feed-created&#x60;: its feed is registered and live. Present only when &#x60;open&#x60; is &#x60;true&#x60;. | [optional]
**requestedAt** | **\DateTime** | When the open kickoff was created, in UTC, following ISO 8601 format. Present only when &#x60;open&#x60; is &#x60;true&#x60;. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
