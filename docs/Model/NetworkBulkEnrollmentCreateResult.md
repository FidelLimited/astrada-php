# # NetworkBulkEnrollmentCreateResult

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\NetworkBulkEnrollmentSummaryLinks**](NetworkBulkEnrollmentSummaryLinks.md) |  |
**id** | **string** | The unique identifier of the open kickoff. |
**subaccountId** | **string** | The subaccount of the open kickoff, the same as the request&#39;s. |
**network** | **string** | The network of the open kickoff, the same as the request&#39;s. |
**bin** | **string** | The leading 6 to 11 digits of the card that opened the kickoff, exactly as submitted. |
**binInfo** | [**\Astrada\Model\NetworkBulkEnrollmentBinInfo**](NetworkBulkEnrollmentBinInfo.md) |  |
**company** | [**\Astrada\Model\NetworkBulkEnrollmentCompany**](NetworkBulkEnrollmentCompany.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkEnrollmentCardAdmin**](NetworkBulkEnrollmentCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContact**](NetworkBulkBankContact.md) |  |
**cardCountBand** | **string** | The estimated number of cards in the program, as a band. &#x60;null&#x60; when not provided. |
**outreach** | **string** | Who contacts the bank. &#x60;astrada&#x60;: Astrada reaches out to the bank, copying the company and the card admin. &#x60;self&#x60;: the company emails the bank itself and copies onboarding@astrada.co so Astrada can guide the setup. |
**consent** | [**\Astrada\Model\NetworkBulkEnrollmentConsent**](NetworkBulkEnrollmentConsent.md) |  |
**state** | **string** | The open kickoff&#39;s state. &#x60;requested&#x60;: it was created less than 90 days ago and no feed has been registered against it yet. &#x60;feed-created&#x60;: a feed was registered against it and that feed is live. |
**networkBulkFeedId** | **string** | The live feed registered against the open kickoff. &#x60;null&#x60; while the kickoff is &#x60;requested&#x60;. |
**customerReferenceId** | **string** | An optional id passed by the customer to associate a context with the enrollment. &#x60;null&#x60; when not provided. |
**createdAt** | **\DateTime** | When the open kickoff was created, in UTC, following ISO 8601 format. Its 90-day window counts from this time. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |
**alreadyOpen** | **bool** | Always &#x60;true&#x60;. Tells this summary apart from the full enrollment. |
**requestId** | **string** | The &#x60;requestId&#x60; this request sent, or &#x60;null&#x60; when it sent none. It is never the &#x60;requestId&#x60; the open kickoff was stored under. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
