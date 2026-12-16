# # EnrollmentLinkDetail

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\SelfLinks**](SelfLinks.md) |  |
**id** | **string** | The link&#39;s identifier. |
**kind** | **string** | - &#x60;cardholder&#x60;: a personal link for one employee. It allows up to 5 session starts and   is used up by the first session that completes something. - &#x60;team&#x60;: a link to share with a team. Every session start counts as a use, up to   &#x60;maxUses&#x60;. |
**subaccountId** | **string** | The subaccount that cards and banks connected through the link join. |
**startingPoint** | **string** | - &#x60;card&#x60;: a person enrolls their own card. Links made before the field existed read as   &#x60;card&#x60;. - &#x60;bank-setup&#x60;: an admin connects the company&#39;s bank. - &#x60;card-and-bank&#x60;: an admin connects a company card and its bank. |
**bankCountryCode** | **string** | The bank country given when a &#x60;bank-setup&#x60; link was created. Absent when none was given. | [optional]
**state** | **string** | - &#x60;active&#x60;: sessions can start. - &#x60;used&#x60;: a personal link whose session completed something. - &#x60;revoked&#x60;: revoked with &#x60;POST /enrollment-links/{linkId}/revoke&#x60; or by deleting its   subaccount. Team links revoked by the former five-active-link limit on   &#x60;POST /subaccounts/{subaccountId}/team-link&#x60; stay revoked. - &#x60;expired&#x60;: an active link past &#x60;expiresAt&#x60;. |
**expiresAt** | **\DateTime** | After this time no session starts from the link. |
**maxUses** | **int** | 1 on a personal link. On a team link, the session starts it allows. |
**uses** | **int** | On a team link, the sessions started so far. On a personal link, 1 once it is used, otherwise 0. |
**starts** | **int** | The sessions started from the link so far. |
**customerReferenceId** | **string** | The reference given when the link was created. Absent when none was given. | [optional]
**platformName** | **string** | The platform name given when the link was created. Absent when none was given. The hosted page ignores it once the account has a brand profile. | [optional]
**organizationName** | **string** | The organization name given when the link was created. Absent when none was given. | [optional]
**returnUrl** | **string** | The return address given when the link was created. Absent when none was given. | [optional]
**createdBy** | [**\Astrada\Model\EnrollmentLinkCreatedBy**](EnrollmentLinkCreatedBy.md) |  |
**createdAt** | **\DateTime** |  |
**updatedAt** | **\DateTime** |  |
**usedAt** | **\DateTime** | When a personal link was used up. | [optional]
**revokedAt** | **\DateTime** | When the link was revoked. | [optional]
**sessions** | [**\Astrada\Model\EnrollmentLinkSession[]**](EnrollmentLinkSession.md) | The sessions started from the link, oldest first. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
