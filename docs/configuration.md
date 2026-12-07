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

## Choosing values

- **Keyspace.** Six digits is a million codes. With five attempts per code, a guesser has about a
  1 in 200,000 chance per code issued. Rate-limit code requests per user or IP as well, so a guesser
  cannot ask for unlimited fresh codes; see [Limit code requests](recipes/limit-code-requests.md).
- **Lifetime.** Shorter is safer; longer helps slow mail delivery.
- **Characters.** Letters add keyspace at the cost of typing friction.

---

[← Docs index](../README.md#documentation)
