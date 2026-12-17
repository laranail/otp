# Upgrading

What changes between releases, and what stays working.

## From 0.3 to 0.4

Mostly additive. Republish the assets (`php artisan vendor:publish --tag=laranail::otp-assets --force`) to get the new stylesheet and scripts. Three things behave differently:

1. **Letters are upper-cased as they are typed or pasted** for `alpha`, `alphanumeric` and `crockford`, because the server compares upper-case. Pass `case="preserve"` to keep the old behaviour. Numeric inputs are unchanged.
2. **`input` follows the config.** With no `length` or `type` prop it now reads `laranail.otp.length` and `laranail.otp.characters`, so an application issuing eight-character alphanumeric codes gets a matching field without props. Before, it was always six digits unless told otherwise. Pass `length` and `type` to pin them.
3. **The stylesheet is rebuilt** on `currentColor`, so it follows light and dark pages by itself. The 0.3 tokens `--otp-gap`, `--otp-cell-size`, `--otp-radius`, `--otp-border`, `--otp-focus` and `--otp-error` still work. Cells now shrink to fit instead of overflowing.

New: `type="alpha"` and `type="crockford"`, `case`, `size`, `theme` (`outline`, `filled`, `underline`, `pill`) and `accent` props, `groups` on the segmented look, `laranail.otp.ui.size` and `laranail.otp.ui.theme` (`OTP_SIZE`, `OTP_THEME`), and a `Delete` key in the segmented look. If you published the config, add the two `ui` keys from the new `config/otp.php`.

## From 0.2 to 0.3

Additive: nothing in 0.2 changes. 0.3 adds the look components (`input.grouped`, `.segmented`, `.single`, `.masked`), `field`, `styles`, `scripts`, an Alpine engine and its plugin (`otp.alpine.js`), and `laranail.otp.ui.engine` (`OTP_ENGINE`, default `vanilla`). Republish the assets to get the plugin: `php artisan vendor:publish --tag=laranail::otp-assets --force`. If you published the config, add the `ui` section from the new `config/otp.php`; without it the engine defaults to `vanilla`.

## From 0.1 to 0.2

What changes from 0.1.x to 0.2, and what stays working.

## Nothing breaks

Every 0.1.x call still works: `Otp::generate()`, `validate()`, `getOtpValidationRules()`, the `laranail.otp` container binding, `OtpService`, the `otps` table and the four original settings. Each is deprecated in place and earliest removal is 0.3.0 (the facade accessor, now `Contracts\Otp`) or 1.0 (`OtpService`, the binding).

## What to do

1. Update the package and run `php artisan migrate`. Two tables are new, `otp_secrets` and `otp_recovery_codes`; set `OTP_SECRETS_MIGRATE=false` or `OTP_RECOVERY_MIGRATE=false` if you keep those elsewhere.
2. If you published the config, compare it with the new `config/otp.php`: sections for secrets, mode, cleanup, alerts, limits, delivery and recovery were added, and `OTP_CHARACTERS` now also takes `numeric`, `alphanumeric` or `crockford`.
3. Run `php artisan laranail::otp.doctor`.
4. Move new code to the fluent `Otp::code()` and `Otp::verify()` builders when convenient; the old calls need no change.

## Behaviour that changed

| Change | Effect |
|---|---|
| a typed code ignores spaces and hyphens unless the alphabet contains them | a code rejected only for a separator is now accepted; stored hashes are unchanged |
| an alphabet with no lower case reads typed codes case-insensitively, and Crockford `O`, `I`, `L` read as `0`, `1`, `1` | a code rejected only for its case is now accepted |
| settings are read on every call | a config change after the service resolved now applies |
| `forget($identifier)` was added | additive |
| the facade root is `Contracts\Otp` and delegates the old methods | `Otp::fake()` and the builders are available on the facade |
| the licence is MIT | was proprietary in 0.1.x |

## Coming from AuthKit

AuthKit 0.4.0 carried a copy of this code. Once AuthKit depends on `laranail/otp` its own OTP classes forward here; see the AuthKit upgrade notes for its release.

---

[← Docs index](../README.md#documentation)
