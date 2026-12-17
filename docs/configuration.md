# Configuration

Every setting under `laranail.otp`, each readable from `.env`; the first four shape every code.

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

## Table and connection

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.table` | `OTP_TABLE` | `otps` | table for delivered codes and magic links |
| `laranail.otp.connection` | `OTP_CONNECTION` | default | database connection for that table |

Name a table that already holds one-time codes, with the columns `identifier`, `token`, `attempts`, `expires_at` and timestamps, to keep it instead of migrating rows. The migrations create the configured table only when it does not exist.

A package built on this one can go further and construct `Codes\CodeStore` with its own `Otp` subclass as the `model` argument, which keeps its codes in its own table without touching `laranail.otp.table`.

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

## Limits

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.limits.enabled` | `OTP_LIMITS_ENABLED` | `true` | `false` turns every limit off |
| `laranail.otp.limits.cooldown` | `OTP_LIMITS_COOLDOWN` | `60` | seconds before the same destination may be sent another code |
| `laranail.otp.limits.send_max` | `OTP_LIMITS_SEND_MAX` | `5` | codes per destination per window |
| `laranail.otp.limits.send_window` | `OTP_LIMITS_SEND_WINDOW` | `3600` | seconds the send count covers |
| `laranail.otp.limits.verify_max` | `OTP_LIMITS_VERIFY_MAX` | `10` | wrong codes per subject before lockout |
| `laranail.otp.limits.verify_window` | `OTP_LIMITS_VERIFY_WINDOW` | `900` | seconds the lockout counts and lasts |

A `0` turns one limit off. `Limits::send($destination)` runs before delivery, `ensureCanVerify($subject)` before a
check, `failedVerify($subject)` after a wrong code and `verified($subject)` after a right one. A refusal throws
`RateLimited` with `kind` and `retryAfter`, renders as `429` with `Retry-After`, and dispatches `CodeRateLimited`.
Cache keys are keyed hashes, so no address or user id is stored. A check and its hit are separate cache operations,
so two simultaneous requests can both pass by one: the verify limit is a ceiling, not an exact count. Per-code
attempts (`max_attempts`) still apply as well.

## Magic links

`Links\MagicLinks::issue($subject, $purpose, $route, minutes: 15)` returns a signed, expiring URL, and
`consume($request, $purpose)` returns the subject once, or `null` for a changed query, an expired signature or row,
another purpose, a wrong token or a link already used. A link is opened with one conditional delete, so two requests
cannot both succeed, and `revoke($subject, $purpose)` kills every outstanding link. The table holds a keyed hash of
the token under a keyed-hash identifier; the token and subject are never stored in clear. No setting is needed: the
route is yours, and the lifetime is an argument. A mail scanner that prefetches links will use one up, so where that
matters send the link to a page that asks for a click and consume on its POST.

## Authenticator apps

`Otp::apps()` is the registry of apps a secret can be enrolled for. Built in: Google Authenticator and Microsoft
Authenticator (they ignore the algorithm, digits and period in a setup code and always use SHA-1, 6 digits, 30
seconds, so anything else is refused), and 1Password, Bitwarden, Aegis, 2FAS, FreeOTP, Proton Authenticator,
Apple Passwords and a `generic` RFC 6238 profile. The entries record what each app was known to honour in
December 2026; an app can change, so override one with `register()`.

```php
Otp::apps()->register(new AuthenticatorApp('acme-auth', 'Acme Auth', [Algorithm::Sha1, Algorithm::Sha256], [6, 8], [30]));
Otp::totp()->forApp('acme-auth')->digits(8)->enroll($user);            // refused if the app would not honour it
Otp::totp()->uri($secret, $user->email, 'Acme');                       // the otpauth:// setup URI
```

## Delivery

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.delivery.log` | `OTP_DELIVERY_LOG` | `false` | registers a `log` channel that writes the code itself to the log. Development only |

The `mail` channel is registered whenever Laravel's notifications are installed. See [Channels](tools/channels.md).

## Events and security alerts

Events carry owner and counts and never a code or secret: `CodeSent`, `CodeDeliveryFailed`, `CodeVerified`,
`CodeVerificationFailed`, `CodeRateLimited`, `RecoveryCodeUsed`, `RecoveryCodesRegenerated`, `SecretEnrolled`,
`SecretConfirmed`, `SecretRemoved`. With `laranail.otp.alerts.enabled` (`OTP_ALERTS`, default off) a notifiable
owner is notified through `laranail.otp.alerts.channels` (default `['mail']`) when a recovery code is used, the set is replaced, or an authenticator is added or removed.
Alerts are silent in dev and demo mode, and a missing or non-notifiable owner is skipped.

## Cleanup

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.cleanup.grace_minutes` | `OTP_CLEANUP_GRACE_MINUTES` | `60` | codes and links expired this long are removed |
| `laranail.otp.cleanup.recovery_days` | `OTP_CLEANUP_RECOVERY_DAYS` | `30` | spent recovery codes are kept this long |
| `laranail.otp.cleanup.unconfirmed_hours` | `OTP_CLEANUP_UNCONFIRMED_HOURS` | `24` | an unconfirmed enrolment is removed after this |
| `laranail.otp.cleanup.schedule` | `OTP_CLEANUP_SCHEDULE` | `false` | `true` runs the command daily |

`php artisan laranail::otp.prune` removes them and `--preview` only counts. Live codes, unused recovery codes and
confirmed authenticators are never touched.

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

## Browser engine

| Key | Env | Default | Meaning |
|---|---|---|---|
| `laranail.otp.ui.engine` | `OTP_ENGINE` | `vanilla` | which script drives the Blade input: `vanilla` (`otp.js`) or `alpine` (the plugin). A component's own `engine` prop wins |
| `laranail.otp.ui.size` | `OTP_SIZE` | `md` | cell size of every input: `sm`, `md` or `lg`. A component's own `size` prop wins |
| `laranail.otp.ui.theme` | `OTP_THEME` | `outline` | look of every input: `outline`, `filled`, `underline` or `pill`. A component's own `theme` prop wins |

## Choosing values

- **Keyspace.** Six digits is a million codes. With five attempts per code, a guesser has about a
  1 in 200,000 chance per code issued. Rate-limit code requests per user or IP as well, so a guesser
  cannot ask for unlimited fresh codes; see [Limit code requests](recipes/limit-code-requests.md).
- **Lifetime.** Shorter is safer; longer helps slow mail delivery.
- **Characters.** Letters add keyspace at the cost of typing friction.

---

[← Docs index](../README.md#documentation)
