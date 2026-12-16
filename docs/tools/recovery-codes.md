# Recovery codes

Single-use codes for a user who has lost their authenticator, issued, shown once and consumed through `Otp::recovery()`.

```php
$codes = Otp::recovery()->count(8)->issue($user);        // list of display strings, shown once
Otp::recovery()->consume($user, $request->string('recovery_code'));   // true once per code
Otp::recovery()->remaining($user);                        // unused codes left
```

`issue()` replaces the user's previous set. A typed code is read without hyphens or spaces, in either case, with `O`, `I` and `L` read as `0`, `1` and `1`.

## Strategies

| Strategy | Keeps | Use when |
|---|---|---|
| `hashed` (default) | a keyed hash only | codes are shown once and never again |
| `reversible` | the hash and an encrypted copy | the user may view their unused codes again with `reveal($user)` |

A code is looked up by an HMAC keyed with the application key and used by one conditional update, so two requests with the same code cannot both pass. Settings are under `laranail.otp.recovery`; see [Configuration](../configuration.md#recovery-codes).

## UI

[`<x-laranail-otp::recovery-codes>`](blade-components.md) lists the codes with copy and download buttons, and `<x-laranail-otp::challenge>` offers a recovery code beside the authenticator field at sign-in.

Events: `RecoveryCodeUsed` and `RecoveryCodesRegenerated` carry the owner and counts, never a code.

---

[← Docs index](../../README.md#documentation)
