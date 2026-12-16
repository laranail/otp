# Configuration

Four settings, each readable from `.env`.

## Settings

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.length` | `OTP_LENGTH` | `6` | Characters per code |
| `laranail.otp.validity` | `OTP_VALIDITY` | `10` | Minutes a code stays valid |
| `laranail.otp.characters` | `OTP_CHARACTERS` | `0123456789` | Characters a code is drawn from; multibyte characters are fine |
| `laranail.otp.max_attempts` | `OTP_MAX_ATTEMPTS` | `5` | Wrong codes an identifier may submit before its code is deleted |

Length, validity and attempts must be whole numbers of at least 1. Values from `.env` arrive as
strings and are accepted; anything else (`0`, `abc`, `8abc`, `1.5`) fails with a message naming the key when the
service is first resolved. Characters must not be empty.

## Publish the config file

```bash
php artisan vendor:publish --tag=laranail::otp-config --provider="Simtabi\Laranail\Otp\Providers\OtpServiceProvider"
```

## Alphabets

`laranail.otp.characters` (`OTP_CHARACTERS`) takes the characters themselves or one of three names:
`numeric` (`0123456789`), `alphanumeric` (`A-Z0-9`) and `crockford` (Crockford's base32, without
`I`, `L`, `O` and `U`, so a code read aloud or copied by hand is not mistaken). A code typed in lower
case is accepted when the alphabet has no lower case, and a Crockford code typed with `O`, `I` or
`L` is read as `0`, `1` and `1`. An alphabet that mixes cases stays exact.

## Authenticator secrets

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.secrets.table` | `OTP_SECRETS_TABLE` | `otp_secrets` | table that holds enrolled authenticators |
| `laranail.otp.secrets.migrate` | `OTP_SECRETS_MIGRATE` | `true` | set to `false` when the application keeps its secrets elsewhere; the package then neither loads nor publishes the table |

Secrets are encrypted with the application key through Eloquent's `encrypted` cast. After a key
change, list the old key in `APP_PREVIOUS_KEYS`; a secret that no key can decrypt never verifies.
`migrate` is read before the package config is merged, so set it in the application's own
`config/laranail/otp.php`, not only in the environment of a published copy.

## Dev and demo mode

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.mode.driver` | `OTP_MODE` | `off` | `off`, `dev`, `demo`, or `auto` (follow `laranail/demo-mode` when installed and active) |
| `laranail.otp.mode.environments` | | `local`, `testing`, `demo`, `staging` | the only environments where a sandbox is honoured |
| `laranail.otp.mode.fixed_code` | `OTP_FIXED_CODE` | none | demo code accepted for any identifier; set it from the environment |

In `dev` and `demo` nothing reaches a real channel: the message is captured in an outbox and `CodeSent` is still
dispatched. In `demo`, the fixed code validates for any identifier and consumes nothing, so pick one that is
published to visitors and protects nothing. The mode fails closed: a sandbox driver in an environment that is not
listed reads as `off`, and `ModeResolver::problem()` says why.

Two route middleware ship, named for the vendor and package:

| Alias | Effect |
|---|---|
| `laranail-otp-expose` | adds `X-Otp-Mode` in a sandbox, and in `dev` alone `X-Otp-Code` with the last captured code, for browser and API tests |
| `laranail-otp-mode:dev,demo` | the route answers 404 unless one of the listed modes is active, for a development inbox |

## Recovery codes

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.recovery.strategy` | `OTP_RECOVERY_STRATEGY` | `hashed` | `hashed` keeps nothing readable; `reversible` also keeps an encrypted copy so unused codes can be shown again |
| `laranail.otp.recovery.count` | `OTP_RECOVERY_COUNT` | `8` | codes per set |
| `laranail.otp.recovery.length` | `OTP_RECOVERY_LENGTH` | `10` | characters per code, at least 8 (Crockford alphabet, about 5 bits each) |
| `laranail.otp.recovery.group` | `OTP_RECOVERY_GROUP` | `5` | group size for display (`ABCDE-FGHJK`) |
| `laranail.otp.recovery.table` | `OTP_RECOVERY_TABLE` | `otp_recovery_codes` | table name |
| `laranail.otp.recovery.migrate` | `OTP_RECOVERY_MIGRATE` | `true` | `false` skips the table, like the secrets setting |

A code is looked up by an HMAC keyed with the application key and used by one conditional update, so
two requests with the same code cannot both pass. Typed codes are read without hyphens or spaces,
in either case, with `O`, `I` and `L` read as `0`, `1` and `1`. Throttle attempts at the edge as for
any sign-in step.

## Choosing values

- **Keyspace.** Six digits is a million codes. With five attempts per code, a guesser has about a
  1 in 200,000 chance per code issued. Rate-limit code requests per user or IP as well, so a guesser
  cannot ask for unlimited fresh codes; see [Limit code requests](recipes/limit-code-requests.md).
- **Lifetime.** Shorter is safer; longer helps slow mail delivery.
- **Characters.** Letters add keyspace at the cost of typing friction.

---

[← Docs index](../README.md#documentation)
