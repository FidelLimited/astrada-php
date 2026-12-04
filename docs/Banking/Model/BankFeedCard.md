# # BankFeedCard

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**id** | **string** | The minted card&#39;s identifier on the cards platform. |
**subscriptionId** | **string** | The bank-feed card subscription created by the mint. |
**last4digits** | **string** | The card number&#39;s last 4; equals this account&#39;s mask by construction. |
**network** | **string** | The card network when the institution implies it (e.g. &#x60;amex&#x60;); null until a PAN enrollment upgrades the card in place. |
**enrollmentType** | **string** | Always &#x60;bank-feed&#x60;; the enrollment transport this card was materialized through. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
