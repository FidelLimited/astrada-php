# # BankLink

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Banking\Model\BankLinkLinks**](BankLinkLinks.md) |  |
**id** | **string** | The client-provided identifier of the bank link. Must be alphanumeric with hyphens and underscores only. |
**accountId** | **string** | The unique identifier of the account that owns this bank link. |
**subaccountId** | **string** | The unique identifier of the subaccount associated with this bank link. |
**state** | **string** | Current state of the bank link. - &#x60;pending&#x60;: The link has been created and is awaiting user enrollment. - &#x60;completed&#x60;: The user has successfully connected their bank account. - &#x60;expired&#x60;: The link has expired without being completed. |
**provider** | **string** | Open-banking provider this link was created on. Fixed at creation: every later operation on the link uses this value. Links created before provider selection existed are &#x60;plaid&#x60;. | [optional]
**hostedLink** | **string** | The hosted URL where the user can complete the bank enrollment. This link expires after 4 hours and is automatically refreshed when retrieved via GET. |
**linkExpiresAt** | **\DateTime** | Date and time when the hosted link expires, in UTC, following ISO 8601 format. |
**completedAt** | **\DateTime** | Date and time when the bank link enrollment was completed, in UTC, following ISO 8601 format. Only present when state is &#x60;completed&#x60;. | [optional]
**lastRejection** | [**\Astrada\Banking\Model\BankLinkLastRejection**](BankLinkLastRejection.md) |  | [optional]
**lastMintFailure** | [**\Astrada\Banking\Model\BankLinkLastMintFailure**](BankLinkLastMintFailure.md) |  | [optional]
**filters** | [**\Astrada\Banking\Model\BankLinkFilters**](BankLinkFilters.md) |  | [optional]
**bankAccounts** | [**\Astrada\Banking\Model\BankLinkBankAccount[]**](BankLinkBankAccount.md) | Summary of bank accounts created from this link. Only present when state is &#x60;completed&#x60; and accounts exist. | [optional]
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
