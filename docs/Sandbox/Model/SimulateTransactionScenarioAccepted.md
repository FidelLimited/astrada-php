# # SimulateTransactionScenarioAccepted

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**transactions** | [**\Astrada\Sandbox\Model\SimulateTransactionScenarioTransaction[]**](SimulateTransactionScenarioTransaction.md) | The transactions created by the scenario. Each entry lists the ids of the transaction messages published for that transaction; use &#x60;GET /transaction-messages/{transactionMessageId}&#x60; to retrieve each message once it has been processed. |
**network** | **string** | The card network the scenario ran on. Always returned by the sandbox API; optional here so a client keeps working against a server that does not send it. | [optional]
**networkSource** | **string** | Where &#x60;network&#x60; came from. Always returned together with &#x60;network&#x60;. - &#x60;request&#x60;: the &#x60;network&#x60; field of the request. - &#x60;card&#x60;: the card&#39;s own network. - &#x60;scenarioDefault&#x60;: the scenario&#39;s own default network, because the   request had no &#x60;network&#x60; and the card&#39;s network could not be read:   the access token lacks &#x60;cards:read&#x60;, the card is not found, the   read fails, or the card&#39;s network is not one of the &#x60;network&#x60;   values. The message times then follow the scenario&#39;s network,   which may not be the card&#39;s. | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
