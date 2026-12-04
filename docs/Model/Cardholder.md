# # Cardholder

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**links** | [**\Astrada\Model\SelfLinks**](SelfLinks.md) |  |
**corporate** | [**\Astrada\Model\CardholderCorporate**](CardholderCorporate.md) |  |
**firstName** | **string** | The first name of the cardholder. When created for a card entered by number, every word of the &#x60;cardholderName&#x60; sent but the last; &#x60;null&#x60; when that name is one word. | [optional]
**lastName** | **string** | The last name of the cardholder. When created for a card entered by number, the last word of the &#x60;cardholderName&#x60; sent. | [optional]
**email** | **string** | Cardholder email address | [optional]
**postalCode** | **string** | Cardholder postal code as provided by the card network. Format varies by country; no validation or normalization is applied. | [optional]
**createdAt** | **\DateTime** | Date and time when this resource was created, in UTC, following ISO 8601 format. |
**updatedAt** | **\DateTime** | Date and time when this resource was last updated, in UTC, following ISO 8601 format. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
