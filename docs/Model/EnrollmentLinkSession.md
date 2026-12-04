# # EnrollmentLinkSession

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The session&#39;s identifier. |
**state** | **string** | - &#x60;open&#x60;: started and not yet completed. - &#x60;completed&#x60;: the page reported the session&#39;s outcome. - &#x60;expired&#x60;: an open session past &#x60;expiresAt&#x60;. It can no longer complete. |
**startedAt** | **\DateTime** |  |
**expiresAt** | **\DateTime** | 60 minutes after &#x60;startedAt&#x60;. |
**completedAt** | **\DateTime** |  | [optional]
**outcome** | [**\Astrada\Model\EnrollmentLinkSessionOutcome**](EnrollmentLinkSessionOutcome.md) |  | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
