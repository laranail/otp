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

## Choosing values

- **Keyspace.** Six digits is a million codes. With five attempts per code, a guesser has about a
  1 in 200,000 chance per code issued. Rate-limit code requests per user or IP as well, so a guesser
  cannot ask for unlimited fresh codes; see [Limit code requests](recipes/limit-code-requests.md).
- **Lifetime.** Shorter is safer; longer helps slow mail delivery.
- **Characters.** Letters add keyspace at the cost of typing friction.

---

[← Docs index](../README.md#documentation)
