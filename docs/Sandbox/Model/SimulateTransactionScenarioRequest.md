# # SimulateTransactionScenarioRequest

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**scenario** | **string** | The predefined scenario to simulate. |
**cardId** | **string** | The identifier of the enrolled card to transact against. |
**subaccountId** | **string** | The subaccount identifier the card belongs to. |
**amount** | **int** | Optional transaction amount in minor units, by the currency&#39;s ISO 4217 exponent (cents for USD; JPY and KRW have none, so &#x60;450&#x60; is 450 JPY). When omitted, the scenario&#39;s default amount is used. Amounts you read back are decimals in the main unit (&#x60;4500&#x60; USD reads back as &#x60;45.00&#x60;). | [optional]
**currency** | **string** | Optional ISO 4217 three-letter currency code, case insensitive. A code that is not a currency transactions can be made in is rejected with &#x60;400&#x60;. When omitted, the scenario&#39;s default currency is used. | [optional]
**network** | **string** | Optional card network to run the scenario on. When omitted, the card&#39;s own network is used, read from the card with your access token. The scenario&#39;s own default network is used instead when the card&#39;s network cannot be read: the token lacks &#x60;cards:read&#x60;, the card is not found, the read fails, or its network is not one of these values.  The network shapes message times the way production does for that network. Visa times are in UTC and end in &#x60;Z&#x60;. Mastercard times are the merchant&#39;s local time with no time zone. Settlement messages on both networks carry their date at &#x60;23:59:59&#x60;. | [optional]
**source** | **string** | Optional ingestion-source tag applied to every message the scenario emits, so simulated activity can be attributed to a given network feed. When omitted, defaults to the scenario&#39;s own source if it sets one (the &#x60;amex_auth_*&#x60; scenarios default to &#x60;amexrta&#x60;), else &#x60;tns&#x60;, or &#x60;amexgl&#x60; when the resolved network is AMEX. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
