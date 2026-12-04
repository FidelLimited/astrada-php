# # NetworkBulkEnrollment

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\NetworkBulkEnrollmentLinks**](NetworkBulkEnrollmentLinks.md) |  |
**id** | **string** | The unique identifier of this network bulk enrollment. |
**subaccountId** | **string** | The unique identifier of the subaccount the card program enrolls into. |
**network** | **string** | The network of the card program. |
**bin** | **string** | The leading 6 to 11 digits of the card that opened the kickoff, exactly as submitted. |
**binInfo** | [**\Astrada\Model\NetworkBulkEnrollmentBinInfo**](NetworkBulkEnrollmentBinInfo.md) |  |
**company** | [**\Astrada\Model\NetworkBulkEnrollmentCompany**](NetworkBulkEnrollmentCompany.md) |  |
**cardAdmin** | [**\Astrada\Model\NetworkBulkEnrollmentCardAdmin**](NetworkBulkEnrollmentCardAdmin.md) |  |
**bankContact** | [**\Astrada\Model\NetworkBulkBankContact**](NetworkBulkBankContact.md) |  |
**cardCountBand** | **string** | The estimated number of cards in the program, as a band. &#x60;null&#x60; when not provided. |
**outreach** | **string** | Who contacts the bank. &#x60;astrada&#x60;: Astrada reaches out to the bank, copying the company and the card admin. &#x60;self&#x60;: the company emails the bank itself and copies onboarding@astrada.co so Astrada can guide the setup. |
**consent** | [**\Astrada\Model\NetworkBulkEnrollmentConsent**](NetworkBulkEnrollmentConsent.md) |  |
**state** | **string** | &#x60;requested&#x60; until a network bulk feed is registered with this enrollment&#39;s id, then &#x60;feed-created&#x60;. Astrada does not set &#x60;cancelled&#x60; today. A kickoff that is never followed by a feed keeps &#x60;requested&#x60;, also after its 90 days (see &#x60;POST /network-bulk-enrollments&#x60;). |
**networkBulkFeedId** | **string** | The network bulk feed registered with this enrollment&#39;s id on &#x60;POST /network-bulk-feeds&#x60;. &#x60;null&#x60; until then. |
**customerReferenceId** | **string** | An optional id passed by the customer to associate a context with the enrollment. &#x60;null&#x60; when not provided. |
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
