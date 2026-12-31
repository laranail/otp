# Limits

Rate limits for sending and verifying, applied by the [manager](otp-manager.md) around every delivered code. The verify lockout also applies to `Otp::totp()->verify()` and `Otp::recovery()->consume()`, and so to their rules: a locked owner gets `false`, and `CodeRateLimited` is dispatched. `Otp::totp()->confirm()` and `SecretManager::verifySecret()` are not counted.

| Limit | Stops | Settings |
|---|---|---|
| cooldown | a second code to the same destination too soon | `laranail.otp.limits.cooldown` |
| send ceiling | too many codes to one destination per window | `send_max`, `send_window` |
| verify lockout | too many wrong codes for one subject | `verify_max`, `verify_window` |

A refusal throws `RateLimited` (with `kind` and `retryAfter`), renders as `429` with a `Retry-After` header and dispatches `CodeRateLimited`. A refused send does not replace the code the user already holds. Cache keys are keyed hashes, so no address or user id is stored.

A destination is compared without case or surrounding space, and a phone number by its digits alone, so `+254 700 123456` and `+254700123456` share one cooldown. The limits are per destination and per subject, not per client: throttle the route that sends by IP too.

The send limits and the lockout of the authenticator and recovery rules decide on the cache's atomic increment, so requests that arrive together cannot exceed them. For delivered codes the lockout check and its hit are separate operations, so simultaneous requests can pass it: treat it as a ceiling, not an exact count. The per-code `max_attempts` still applies underneath. Settings, including turning one off with `0`, are in [Configuration](../configuration.md#limits). The `ValidOtp` rule answers a locked-out subject with the same message as a wrong code.

---

[← Docs index](../../README.md#documentation)
