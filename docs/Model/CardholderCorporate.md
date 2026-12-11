# # CardholderCorporate

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**alternativeEmployeeId** | **string** | An alternative employee identifier, typically configured for specific enterprise integrations. | [optional]
**employeeId** | **string** | The unique identifier of the employee | [optional]
**id** | **string** | The **company ID**: the identifier the bank or card network gives the cardholder&#39;s company in the network bulk feed. Every card from the same company carries the same value, so it is the field to group cards by company.  - **Visa (VCF and VBDS)**: the company ID, the &#x60;C&#x60; in the feed&#39;s RPIC network reference (&#x60;RegionId_ProcessorId_IssuerId_CompanyId&#x60;), always its last segment. For the feed &#x60;1_123_45_6789&#x60; (or the VCF PIC form &#x60;123_45_6789&#x60;), &#x60;corporate.id&#x60; is &#x60;6789&#x60;. - **Mastercard (SmartData)**: the company ID from the file, which Mastercard calls the corporation number. It is never repeated as &#x60;legalEntity.id&#x60; (SmartData&#39;s &#x60;legalEntity&#x60; has a &#x60;name&#x60; only), so use &#x60;corporate.id&#x60; to key these cards by company. - **American Express**: the company ID, the 6-digit corporate ID (CID), such as &#x60;014640&#x60;. For a feed whose network reference is the CID, &#x60;corporate.id&#x60; is that same value.  &#x60;null&#x60; when the feed does not supply one. The legal entity within the company is in &#x60;legalEntity&#x60;. | [optional]
**legalEntity** | [**\Astrada\Model\CardholderCorporateLegalEntity**](CardholderCorporateLegalEntity.md) |  | [optional]
**networkToken** | **string** | The network token the card network issued for the card, for a tokenized American Express card. It is the same token the network sends you in its own files, so it is a stable identifier for matching the cardholder to your records. On these cards the card&#39;s &#x60;first6digits&#x60; and &#x60;last4digits&#x60; are the token&#39;s digits, not the physical card&#39;s. Present only for tokenized American Express cards; absent otherwise, never null. Always the card&#39;s current value, also when the cardholder is embedded on a transaction. | [optional] [readonly]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
