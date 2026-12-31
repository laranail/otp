# Authenticator apps and TOTP

Enrol an authenticator secret for a user, show the setup key, confirm it with a first code and verify later codes (RFC 6238 TOTP, RFC 4226 HOTP) through `Otp::totp()`.

## Enrol and confirm

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$secret = Otp::totp()->forApp('google-authenticator')->enroll($user, 'Phone');
$uri    = Otp::totp()->uri($secret, $user->email, 'Acme');   // otpauth://totp/...

// after the user types the first code from the app:
Otp::totp()->confirm($secret, $request->string('code'));      // true once, then the secret is active
Otp::totp()->verify($user, $request->string('code'));         // later sign-ins
```

`enroll()` returns an unconfirmed secret that `verify()` ignores until `confirm()` succeeds. Unconfirmed enrolments older than `laranail.otp.cleanup.unconfirmed_hours` are removed by [the prune command](cleanup.md). Show the setup key and link with [`<x-laranail-otp::qr>`](blade-components.md); the package draws no QR image.

## Settings and window

`digits()` (6 to 8), `period()` (seconds), `algorithm()` (`sha1`, `sha256`, `sha512`) and `window()` (steps either side of now that are accepted, default 1) refine one call. Each returns a new builder.

## Replay protection

A code is accepted once. A second use of the same code in the same time step is refused, and so is the unused code of an earlier step once a later one has been accepted, so a code seen over a shoulder or in a log cannot be replayed within its window. A claim is kept for as long as the window can still accept the code, `(2 * window + 1) * period` seconds; a `ReplayGuard` of your own must do the same. The guard is cache-backed (`ReplayGuard`), so it needs a shared cache store; the [doctor](doctor.md) warns about an `array` or `null` store. HOTP counters are advanced in the database, and a look-ahead window resynchronises a device that has run ahead.

## Where secrets live

Secrets are in the `otp_secrets` table, encrypted with the application key by Eloquent's `encrypted` cast, so a database dump alone cannot produce codes. After a key change list the old key in `APP_PREVIOUS_KEYS`. Add the `HasOtp` trait to the user model for `otpSecrets()` and `otpRecoveryCodes()` relations.

## The app registry

`Otp::apps()` lists the apps a secret can be enrolled for. Google Authenticator and Microsoft Authenticator ignore the algorithm, digits and period of a setup code and always use SHA-1, 6 digits and 30 seconds, so `forApp()` refuses any other setting for them. 1Password, Bitwarden, Aegis, 2FAS, FreeOTP, Proton Authenticator, Apple Passwords and a `generic` RFC 6238 profile are also built in. The table records what each app was known to honour in December 2026; apps change, so override one with `register()`, or add your own:

```php
Otp::apps()->register(new AuthenticatorApp('acme-auth', 'Acme Auth', [Algorithm::Sha1, Algorithm::Sha256], [6, 8], [30]));
```

Events: `SecretEnrolled`, `SecretConfirmed`, `SecretRemoved`; see [Events and alerts](events-and-alerts.md).

---

[← Docs index](../../README.md#documentation)
