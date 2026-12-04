# # FailureReason

## Properties

Name | Type | Description | Notes
------------ | ------------- | ------------- | -------------
**category** | **string** | Stable, provider-agnostic failure category an integrator can branch on without enumerating raw issuer codes. |
**description** | **string** | Human-readable explanation of the failure, safe to relay to the cardholder. |
**retryable** | **bool** | Whether the cardholder can retry now and plausibly succeed. |
**issuerMessage** | **string** | The issuer&#39;s own cardholder-facing message, when provided (frictionless declines only). | [optional]
**code** | **string** | Raw provider reason code (e.g. a 3DS &#x60;transStatusReason&#x60; or a Stripe &#x60;decline_code&#x60;), surfaced for support escalation. | [optional]
**providerMessage** | **string** | The payment provider&#39;s cardholder-safe message for the specific failure code (e.g. \&quot;Your card does not support this type of purchase.\&quot;). Finer-grained than the category-level &#x60;description&#x60;; absent when the provider supplied none. | [optional]
**adviceCode** | **string** | The issuer&#39;s advice code on authorization declines, verbatim from the payment provider. Documented values: &#x60;try_again_later&#x60;, &#x60;do_not_try_again&#x60;, &#x60;confirm_card_data&#x60;; values the provider introduces later pass through unchanged. Absent when the issuer gave no advice (e.g. 3-D Secure authentication failures). | [optional]
**acsReferences** | [**\Astrada\Model\FailureReasonAcsReferences**](FailureReasonAcsReferences.md) |  | [optional]

[[Back to Model list]](../../README.md#models) [[Back to API list]](../../README.md#endpoints) [[Back to README]](../../README.md)
