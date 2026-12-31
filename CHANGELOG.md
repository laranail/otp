# Changelog

All notable changes to `laranail/otp` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.4.1] - 2027-01-05

### Security

- A used authenticator code could be accepted a second time when the period or window made it live longer than the 150 seconds its replay claim was kept (for example a 60-second period, or a window of 3 or more). The claim now lasts as long as the code does.
- `ValidOtp::totp()` and `ValidOtp::recovery()` had no attempt limit, so an authenticator code could be guessed without bound. Both now apply the verify lockout (`laranail.otp.limits.verify_max` and `verify_window`).
- The resend cooldown and send ceiling could be bypassed by punctuating a phone number differently (`+254 700 123456`, `+254-700-123456`). Phone numbers are now counted by their digits.
- Requests sent at the same moment could all pass the resend cooldown and send ceiling. Both now decide on the atomic count.
- Values forwarded to the field through `<x-laranail-otp::form :input="[...]">`, such as `placeholder` or a `data-*` attribute, were printed unescaped, so user-controlled text there was a cross-site scripting hole.
- `Otp::totp()->verify()` and `Otp::recovery()->consume()` (and `SecretManager::verify()`, `RecoveryCodes::consume()`) had no attempt limit when called directly. They now count towards the verify lockout and return `false` once an owner is locked.
- After a code was accepted, the unused code of an earlier step in the window was still accepted. It is now refused (RFC 6238 section 5.2). A `ReplayGuard` of your own keeps its previous behaviour.
- Two codes requested for the same identifier at the same moment could both stay usable. Only the newest is kept.
- Guesses at a delivered code sent at the same moment could all pass the verify lockout. An attempt is now counted before the code is compared.
- A purpose containing `:` could verify, or lock out, the code of a different purpose and subject (`login:team` with `ama` read the code of `login` with `team:ama`). `Otp::verify()` and `ValidOtp::code()` now answer `false` for such a purpose, which `send()` already refused.
- `laranail::otp.doctor` now warns when the log delivery channel is on, because it writes codes to the log.
- The `accent` prop accepted `url()`, which in a style attribute makes the browser fetch an address. Only colour and arithmetic functions are accepted now, on both input components.
- The minimum `illuminate/*` version is now 13.46: `laravel/framework` below it carries published advisories, among them ones in validation, signed URLs and Blade attribute escaping.

### Fixed

- A security alert that could not be sent threw out of the action it reported, after that action had happened: a recovery code was used up and the sign-in failed. The failure is now reported and the action succeeds.

## [0.4.0] - 2026-12-17

### Added

- More looks and behaviours for the input: `joined` and `keycap` themes, `fill` (cells stretch to the container), `placeholder` characters, a visible divider between groups (`separator`), `mask` with a `reveal` toggle, a `live` status line, disabled and read-only states, and a `gate` that keeps the form's submit button disabled until the code is complete. The `form` component forwards any input prop through `input`, and its resend button clears the field and refocuses it. Both the vanilla and Alpine engines support all of it.
- Alphanumeric and other code shapes in the browser. Types `alpha` and `crockford` join `numeric` and `alphanumeric`; a `case` prop (`upper`, `lower`, `preserve`) converts letters as they are typed or pasted, upper by default for anything with letters. Crockford input folds O to 0 and I or L to 1 and drops U, as the server does.
- Any length from 1, with cells that shrink to fit a narrow screen, so a nine-character code no longer overflows a phone.
- `groups` on the segmented look leaves a wider gap between blocks of cells (`123  456`); cells carry `data-otp-group-end`.
- Restyling with no effort: `size` (`sm`, `md`, `lg`), `theme` (`outline`, `filled`, `underline`, `pill`) and `accent` props, and `laranail.otp.ui.size` and `laranail.otp.ui.theme` (`OTP_SIZE`, `OTP_THEME`). `otp.css` is rebuilt on `currentColor`, so it follows light and dark pages without a setting, and adds filled-cell, complete, submitting and error states, a reduced-motion-safe error shake, and forced-colours support. A full token list sits at the top of the file.
- A `Delete` key in the segmented look (both engines), `data-filled` on typed cells, mobile keyboards that capitalise for letter codes, and an `enterkeyhint` on cells.
- `typeTraits` and `defaultCase` exports from `otp.js`, shared by both engines.

### Changed

- `input` takes its `length` and `type` from `laranail.otp.length` and `laranail.otp.characters` when the props are not given, so a field matches the codes the package issues. It was six digits unless told otherwise.
- Letters are upper-cased as they are entered (`case="preserve"` restores the old behaviour).
- An unknown `type` error now lists all four types.

See [upgrading](docs/upgrading.md) for the three behaviour changes.

## [0.3.2] - 2026-12-17

### Fixed

- The Alpine engine's auto-submit never fired for the segmented look. It called `requestSubmit()` before Alpine had written the code into the hidden `required` field, so the browser refused the submit and the form stayed in `submitting`. It now waits for Alpine's next tick. The browser tests now refuse a submit while the field is empty, as a browser does.
- The grouped, single and masked looks had no box, so the field read as floating text. `otp.css` now gives them the same border, radius and padding variables as the segmented cells, and a test checks each look has a border rule.

Both were found by running the preset's real confirm-password page in a browser.

## [0.3.1] - 2026-12-17

### Fixed

- `otp.css` defined its custom properties (`--otp-cell-size`, `--otp-border` and the rest) only on `[data-otp-input]`, which the Alpine engine's root does not carry, so the Alpine segmented look rendered as unstyled wide inputs. They now apply to `[data-otp-alpine]` too, and a test checks that every root hook a component renders is covered. Found by driving both engines in a real browser; the jsdom tests do not load CSS.

## [0.3.0] - 2026-12-17

### Added

- One Blade component per look: `<x-laranail-otp::input.grouped>`, `.segmented`, `.single` and `.masked`. Each is `input` with
  the variant fixed and every `input` prop passed through; `input.grouped` defaults to groups of three.
- `<x-laranail-otp::field>`, a labelled code field with a slot below it, as the unit an application or preset wraps, and a
  `hint` prop on `input` that the field points at with `aria-describedby`.
- `<x-laranail-otp::styles />` and `<x-laranail-otp::scripts />` link the published assets and render nothing before they are
  published; `scripts` mounts every component on load and takes a `nonce`.
- An Alpine engine: `<x-laranail-otp::input engine="alpine">`, or `laranail.otp.ui.engine` (`OTP_ENGINE`) for every input. It renders
  Alpine directives in place of `data-otp-input`, driven by the new `otp.alpine.js` plugin (`Alpine.plugin(otpAlpine)`) over the same
  controller as `otp.js`. Alpine stays the application's own; nothing here loads it. The browser tests run each scenario through both
  engines against the markup Blade renders (`tests/fixtures`) and require identical results.
- Recipe "Use the Alpine engine", and the engine setting in the configuration reference.

### Changed

- `formatGroups` is exported from `otp.js`, so the plugin shares the grouping rule.

## [0.2.0] - 2026-12-16

### Added

- The test base reads `DB_CONNECTION` (`mysql` or `pgsql`, with the usual `DB_*` variables) so the whole suite can run on a real server, and a new test rolls every migration back and forward again. Both ran green on SQLite, MySQL 8.0 and PostgreSQL 16.
- A `JavaScript` workflow runs the browser module's tests (`npm test`) on pull requests, and `tests/Architecture/WorkflowsTest.php`
  guards the workflows: pull requests only, a timeout on every job they run themselves, and an `npm test` step.
- The repository is public: `SECURITY.md` names GitHub private vulnerability reporting first, and `composer.json`
  carries the homepage and documentation URLs.
- `Codes\CodeStore` takes an optional `model` class name, so a host package can keep its codes in a subclass with its
  own table. The default is unchanged.
- Table and connection: `laranail.otp.table` (`OTP_TABLE`) and `laranail.otp.connection` (`OTP_CONNECTION`) name where
  delivered codes and magic links are kept, so an application with a populated table of its own can keep it. The
  migrations create the configured table only when it is missing.
- Docs: installation, getting started, architecture, release and upgrade notes rewritten for 0.2, and a page for
  each subsystem (TOTP and apps, recovery codes, magic links, channels, limits, dev and demo mode, events and
  alerts, cleanup). A conformance test fails on a page missing from the README index, a wrong footer, an
  undocumented config key or environment variable, or a publish tag the package does not register.
- Doctor: `laranail::otp.doctor` runs eight checks (application key, tables, mode, cache driver, channels,
  unscheduled pruning, weak settings, limits) without touching the network, reports the number of checks it
  made, and exits non-zero for a failure or, with `--strict`, any warning.
- UI: six headless Blade components (`input`, `form`, `resend`, `qr`, `recovery-codes`, `challenge`), neutral
  `otp.css`, and a dependency-free `otp.js` with a DOM-free controller, segmented, single, masked and grouped
  inputs, paste and autofill, WebOTP, auto-submit, a seeded resend countdown and recovery-code copy and download.
  Published with `php artisan vendor:publish --tag=laranail::otp-assets`.
- Rules and requests: `Rules\OtpFormat` (also `otp_format`) checks shape only, `Rules\ValidOtp` checks and
  consumes a delivered, authenticator or recovery code, and abstract `VerifyOtpRequest` and `SendOtpRequest`
  return `toData()` objects. Every failure gives one translated message. `CodeStore::isWellFormed()` is the
  shared shape check.
- Authenticator apps: `Apps\AuthenticatorApps` registers the apps a secret can be enrolled for, with ten built in
  (Google and Microsoft Authenticator are strict SHA-1, 6 digits, 30 seconds). `Otp::totp()->forApp()` refuses
  settings an app would not honour, and an application can add its own with `register()`.
- Events and alerts: `CodeVerified`, `CodeVerificationFailed`, `SecretEnrolled`, `SecretConfirmed` and
  `SecretRemoved`, none carrying a code or secret. Opt-in `SecurityAlert` notifications tell an owner when a
  recovery code is used, recovery codes are replaced or an authenticator is added or removed.
- Cleanup: `Cleaner` and `laranail::otp.prune` (`--preview` counts only) remove expired codes and links, spent
  recovery codes and abandoned enrolments after a grace period, with an optional daily schedule.
- Manager: `Contracts\Otp` and the `Otp` facade give immutable builders for delivered codes (`code()`,
  `verify()`), magic links, recovery codes and authenticator enrolment. A subject can be any user instance
  (an Eloquent model or an `Authenticatable`). `send()` checks limits first and forgets the code when delivery
  fails. `Otp::fake()` captures delivery and switches limits off. The 0.1.x facade calls are delegated.
- Magic links: `Links\MagicLinks` issues a signed, expiring URL and accepts it once. The server row holds
  keyed hashes only, a link offered for another purpose is not burned, and `revoke` ends all links for a
  subject and purpose.
- Limits: `Limits\Limits` adds a resend cooldown and a send ceiling per destination and a failed-verify
  lockout per subject on Laravel's rate limiter, with keyed-hash cache keys. A refusal is `RateLimited`
  (`kind`, `retryAfter`, renders `429` with `Retry-After`) and `CodeRateLimited`, which names neither the
  destination nor the subject. `laranail.otp.limits.*` configures it; `0` turns one limit off.
- Dev and demo mode: `Modes\ModeResolver` reads `laranail.otp.mode.*` per call and fails closed outside
  the listed environments. In `dev` and `demo`, `Deliverer` captures messages in an outbox instead of
  sending, and in `demo` a configured fixed code validates for any identifier. `laranail-otp-expose` shows
  the last code in `X-Otp-Code` in dev mode only, and `laranail-otp-mode` hides a route unless a listed mode
  is active. `auto` follows `laranail/demo-mode` when it is installed, with no hard dependency.
- Delivery: `Contracts\Channel` and `ChannelRegistry`, `Delivery\Deliverer` (sends through a named
  channel, classifies failures as `DeliveryFailure` and reports `CodeSent` and `CodeDeliveryFailed`,
  which carry a masked destination and never the code or a transport's error text),
  `NotificationChannel` (any Laravel notification channel, routed on demand), a `mail` channel registered
  when notifications are installed, `ArrayChannel` for tests and `LogChannel`, which writes the code to
  the log and is off unless `laranail.otp.delivery.log` is on.
- Recovery codes: `Recovery\RecoveryCodes` issues a set (default 8 codes of 10 Crockford characters,
  shown `ABCDE-FGHJK`), uses one up through a conditional update, counts what remains and, under the
  `reversible` strategy, shows the unused ones again. The `otp_recovery_codes` table keeps a keyed
  hash to find a code by; `RecoveryCodeUsed` and `RecoveryCodesRegenerated` carry the owner and counts,
  never a code. `laranail.otp.recovery.*` configures it, and `migrate` set to `false` skips the table.
- Code styles: `laranail.otp.characters` accepts the names `numeric`, `alphanumeric` and `crockford`
  (`Codes\Alphabet`) as well as a literal character set. A typed code is read the way its alphabet is
  meant to be: upper case where the alphabet has no lower case, and Crockford's look-alikes resolved.
  `Codes\CodeFormat` groups a code for display (`123-456`). `validate()` now runs a decoy query for an
  identifier that holds no code, so it takes as many queries as a wrong guess.
- Authenticator secrets: the `otp_secrets` table (skipped with `laranail.otp.secrets.migrate` set to
  `false`), the `Eloquent\OtpSecret` model with an encrypted secret, the `Eloquent\HasOtp` trait for
  owners, and `Secrets\SecretManager` to enrol, confirm, verify and remove TOTP and HOTP secrets. An owner
  may hold several; a secret counts only once a right code has confirmed it; an HOTP counter advances
  through one conditional update, so two requests with the same code cannot both pass.
- Replay protection: `Contracts\ReplayGuard`, a cache-backed `Replay\CacheReplayGuard` (atomic `add()`, the
  subject hashed out of the key) and `Verification\TotpVerifier`, which accepts a time step once per
  subject and claims it only for a right code. `Hotp::resync()` recovers a drifted counter from two
  consecutive codes (RFC 4226 section 7.4).
- `Algorithms\Hotp` (RFC 4226) and `Algorithms\Totp` (RFC 6238) with SHA-1, SHA-256 and SHA-512, 6 to 8
  digits and a configurable period. `verify()` compares every candidate in the window and returns the
  matched counter or time step, so a caller can refuse a replay. `Base32` (RFC 4648), `Secret`
  (redacted in debug output, not serialisable) and `KeyUri` (`otpauth://` URIs) complete the set. The
  RFC 4226 and 6238 vectors run as tests, and `pragmarx/google2fa` joins `require-dev` for a
  cross-check.
- `Codes\CodeStore`, the code store behind the `Otp` facade. It reads `laranail.otp.*` on every
  call, so a changed setting applies to the next code, and it adds `forget($identifier)`.
- `validate()` ignores spaces and hyphens typed between groups (`123 456`), unless the configured
  alphabet contains them. Stored hashes are unchanged.

### Changed

- `Services\OtpService` is deprecated in favour of `CodeStore`. It keeps its five-argument
  constructor and every method, and now extends `CodeStore`. Removal not before 1.0.

- The licence is now MIT (it was proprietary), with package metadata (description, keywords,
  authors, support links) in `composer.json`, and the branch alias moves to `0.2.x-dev`.

## [0.1.1] - 2026-12-07

### Added

- A `Static analysis` workflow runs `composer lint` (`laranail-pint --test` against the shared
  config) on every pull request. Nothing in CI checked formatting before, so a pull request could
  merge unformatted. It has no path filter, so it can be made a required check.

- An attempt limit: every `validate()` call reserves one of the code's
  `laranail.otp.max_attempts` attempts (`OTP_MAX_ATTEMPTS`, default 5) before it compares the code,
  so concurrent guesses cannot exceed the limit, and a code that uses them all is deleted. A
  new migration, `update_otps_table_add_attempts`, adds the `attempts` column.
- Larastan at level 8 (`composer phpstan`), run by the `Static analysis` workflow.
- A `docs/` tree: installation, getting started, configuration, architecture, release, a
  reference page for `OtpService` and the model, and a rate-limiting recipe. The README is now a
  short pointer to it.

### Upgrade

- Run `php artisan migrate` to add the `attempts` column. An application that published 0.1.0's
  migrations should publish the new one as well.
- Codes issued before the upgrade were stored encrypted and will no longer validate. They expire
  within `OTP_VALIDITY` minutes, so users holding one ask for a new code.
- The application needs an `APP_KEY`; issuing or checking a code without one throws.
- Code that constructs `OtpService` directly must pass the new `maxAttempts` and `key` arguments
  (`maxAttempts` defaults to 5; `key` has no usable default).

### Changed

- Test credentials are generated at run time with `TestCredentials` instead of being written into
  the tests as literals, which secret scanners reported as leaks. A new guard test,
  `tests/Architecture/NoLiteralCredentialsTest.php`, fails the suite if a literal credential is
  added back, and a second test fails it if a credential's purpose is not a single plain
  lowercase word, since secret scanners read a compound purpose as the credential itself. The
  `laranail/package-tools` floor is now `^0.1.10`, the first release that ships both checks.

- Codes are stored as HMAC-SHA256 of the identifier and the code, keyed with `APP_KEY`, instead of
  encrypted. Encryption is reversible, so anyone with the database and the key could read live
  codes; a hash cannot be read back, and a code issued to one identifier never validates for
  another. The plain code is only on the model `generate()` returns.
- `generate()` deletes any code the identifier already holds, so resending leaves one live code.
- `composer test` runs with `--no-coverage`, so it passes on a machine without a coverage driver.
- The `Tests` workflow runs on every pull request; its path filter meant a change to docs alone
  never reported, which would block a merge once the check is required.
- Removed the unused expectation and helper scaffolding from `tests/Pest.php`.

- The `OtpService` is bound under `laranail.otp`, and the `Otp` facade resolves it there. `otp` is a
  flat container key any sibling package or the host application could also claim.

### Deprecated

- The bare `otp` container key. It is now an alias of `laranail.otp` and still resolves the same
  instance; `OtpServiceProvider::DEPRECATED_BINDING` names it. Resolve `laranail.otp` or use the
  facade instead. It may be removed in the next minor after 0.1. An application that rebinds `otp`
  itself now replaces the alias rather than the package's binding, so the facade keeps resolving
  the package's own service.

### Fixed

- Length, validity and attempts set in `.env` arrive as strings and were rejected by the typed
  constructor; they are now validated as whole numbers of at least 1, with an error naming the
  key. Values such as `8abc` or `1.5` are refused rather than truncated.
- Codes drawn from multibyte characters (`OTP_CHARACTERS=αβγ`) were split into bytes and produced
  invalid codes; characters are now split with `mb_str_split`.
- Two requests with the same right code could both validate. A code is now consumed by one
  conditional delete, and only the request that removed the row gets `true`.
- `validate()` ran an extra existence query before deleting; it now runs one statement on success.
- An empty `OTP_CHARACTERS` now fails when the service is built instead of producing empty codes.

### Security

- Codes can no longer be read from the database (hashing), reused by a race (atomic consume), or
  left live after a resend (old codes cancelled), and each code allows only `max_attempts`
  guesses, concurrent ones included. The limit is per code and a resend starts a new count, so
  applications must also rate-limit code requests; `docs/recipes/limit-code-requests.md` shows how.

## [0.1.0] - 2026-09-01

One-time passcode issuing and verification for Laravel.

First tagged release. The package is pre-1.0, so the public surface is still
free to change; only the latest tag receives fixes.

### Added

- `Otp` facade over the issuing and verification services.
- Eloquent model and migration for stored codes.
- Service provider registering the services and the facade.

[Unreleased]: https://github.com/laranail/otp/compare/v0.4.1...HEAD
[0.4.1]: https://github.com/laranail/otp/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/laranail/otp/compare/v0.3.2...v0.4.0
[0.3.2]: https://github.com/laranail/otp/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/laranail/otp/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/laranail/otp/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/laranail/otp/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/laranail/otp/compare/v0.1.0...v0.1.1
