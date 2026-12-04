# # BankAccountMaintenanceResultJunctionLast4

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**rowsUpdated** | **int** | Links that gained a last 4 in this run. |
**rowsUnresolved** | **int** | Links still without one (the directory did not list the card). |
**directoryUnavailable** | **bool** | True when this action&#39;s own read of the cards directory failed (the mask pass does not fail on it); call again later. |

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
