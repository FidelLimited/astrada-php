# # BankAccount

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Banking\Model\BankAccountLinks**](BankAccountLinks.md) |  |
**id** | **string** | The unique identifier of the bank account. |
**accountId** | **string** | The unique identifier of the account that owns this bank account. |
**subaccountId** | **string** | The unique identifier of the subaccount associated with this bank account. |
**bankLinkId** | **string** | The identifier of the bank link that created this account. Null for accounts that predate persisted link attribution. | [optional]
**externalId** | **string** | The provider account ID for the connected account. |
**cardIds** | **string[]** | The identifiers of cards linked to this bank account for transaction matching, always current. A card links when its last 4 digits match this account&#39;s mask (the same rule applied at bank-link completion and by a scheduled sweep that re-checks each cardless credit account every few hours), or when set manually via PATCH. Every card must be enrolled in this account&#39;s subaccount (PATCH refuses a card being added from another subaccount with &#x60;422&#x60;). |
**noLinkReason** | **string** | Why this credit account has no card. Present ONLY while the account is still cardless; once any card links, the field disappears, so it can never contradict &#x60;cardIds&#x60;. See the identically-named field on the bank link response for the full meaning of each value. | [optional]
**cards** | [**\Astrada\Banking\Model\BankFeedCard[]**](BankFeedCard.md) | Cards MATERIALIZED from this bank account (&#x60;bank-feed&#x60; enrollments minted at bank-link completion for credit accounts whose mask matched no already-enrolled card). Distinct from &#x60;cardIds&#x60;, which is the link surface: a mask-matched card appears in &#x60;cardIds&#x60; only, while a minted card appears in both. Empty for depository and mask-matched-only accounts. |
**institutionName** | **string** | The name of the connected financial institution. |
**institutionId** | **string** | The provider identifier of the connected institution (Plaid &#x60;ins_*&#x60;). Null for connections made before this field was captured. | [optional]
**name** | **string** | The display name of the bank account (e.g. \&quot;Checking\&quot;, \&quot;Savings\&quot;). |
**mask** | **string** | The last 4 digits of the account number. For &#x60;credit&#x60; accounts this is the card number&#39;s last 4; the per-card identity for bank-connected (e.g. American Express) card enrollments. Not guaranteed to be per-card when the institution combines multiple cards into a single account. | [optional]
**type** | **string** | The normalized type of bank account. (Correction: the service has always returned normalized values; the previous &#x60;depository&#x60;/&#x60;credit&#x60; enum understated live behavior. Codegen consumers should regenerate.) |
**subtype** | **string** | The raw provider account subtype (e.g. Plaid &#x60;credit card&#x60;, &#x60;checking&#x60;). Null when the provider did not supply one or for accounts connected before this field was captured. | [optional]
**currency** | **string** | The currency of the account following ISO 4217 format. |
**state** | **string** | Current state of the bank account. - &#x60;active&#x60;: The account is connected and functioning normally. - &#x60;auth_required&#x60;: The account requires re-authentication. - &#x60;disconnected&#x60;: The account has been disconnected from the provider. |
**subscriptionState** | **string** | The health of the underlying aggregator connection backing this account. The account &#x60;state&#x60; above can read &#x60;active&#x60; while the connection has errored or needs re-auth, so this field can read \&quot;active but dead\&quot;. Null if no subscription is linked. | [optional]
**lastSyncedAt** | **\DateTime** | Last successful sync of the backing connection, in UTC, following ISO 8601 format. Pairs with &#x60;subscriptionState&#x60; as the freshness signal. Null until the first sync. | [optional]
**institutionLastCheckedAt** | **\DateTime** | When the bank data provider last reached the bank for this account&#39;s connection, in UTC, following ISO 8601 format. Null when the provider gives no such time or no connection is linked. | [optional]
**institutionLastFailedAt** | **\DateTime** | When the bank data provider last failed to reach the bank for this account&#39;s connection, in UTC, following ISO 8601 format. Null when the provider gives no such time or no connection is linked. | [optional]
**institutionHealth** | [**\Astrada\Banking\Model\BankSubscriptionInstitutionHealth**](BankSubscriptionInstitutionHealth.md) |  | [optional]
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
