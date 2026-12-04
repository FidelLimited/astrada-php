# # Card

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\CardLinks**](CardLinks.md) |  |
**embedded** | [**\Astrada\Model\CardEmbedded**](CardEmbedded.md) |  | [optional]
**id** | **string** | The unique identifier of this card entity. |
**accountId** | **string** | The unique identifier of the account related to this entity. | [optional]
**subaccountId** | **string** | The unique identifier of the subaccount related to this entity. |
**expiryMonth** | **int** | The month the card expires, 1 to 12. A card from a bank sign-in shows 12/2099 until the card is entered by number. When the issuer sends no expiry, Astrada sets a date 24 months after it first received the card. |
**expiryYear** | **int** | The year the card expires, in YYYY format. See &#x60;expiryMonth&#x60; for the values that stand in for a missing expiry. |
**first6digits** | **string** | The first 6 digits of the card number (PAN). Nullable for bank-derived cards (created from a bank connection, where the full PAN is never seen); populated when known (e.g. the SDK captured the BIN before pivoting to the bank flow) and attached when the card is later PAN-enrolled (upgrade-in-place keeps the same card id). | [optional]
**last4digits** | **string** | The last 4 digits of the card number (PAN). |
**network** | **string** | The card network that processes payments for this card. &#x60;null&#x60; occurs only on bank-derived cards whose institution cannot reveal the network from bank data, until the card is PAN-enrolled (upgrade-in-place). | [optional]
**country** | **string** | The country of issuance for this card, as an ISO 3166-1 alpha-3 code. Any valid code can appear, so read this as an open string and accept codes your integration does not know. |
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
