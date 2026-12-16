# Events and security alerts

Every step dispatches an event that carries who and how many, never a code or a secret.

| Event | When |
|---|---|
| `CodeSent`, `CodeDeliveryFailed` | a code was handed to a channel, or the channel failed |
| `CodeVerified`, `CodeVerificationFailed` | a delivered code was checked |
| `CodeRateLimited` | a limit refused a request |
| `RecoveryCodeUsed`, `RecoveryCodesRegenerated` | recovery codes were consumed or replaced |
| `SecretEnrolled`, `SecretConfirmed`, `SecretRemoved` | an authenticator was added, confirmed or removed |

With `OTP_ALERTS=true` a notifiable owner is notified through `laranail.otp.alerts.channels` (default `mail`) when a recovery code is used, the set is replaced, or an authenticator is confirmed or removed. A missing or non-notifiable owner is skipped, and alerts are silent in dev and demo mode.

---

[← Docs index](../../README.md#documentation)
