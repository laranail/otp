# laranail/otp

> One-time passwords for Laravel: delivered codes, authenticator apps (TOTP and HOTP), recovery codes and magic links, with a fluent API, form requests, Blade components and a vanilla JavaScript module.

Requires PHP 8.4 or 8.5 and Laravel 13; this is the 0.3 line.

The package is not listed on Packagist yet, so it carries no registry badge, and it installs from this repository; its docs live in [`docs/`](docs/). The licence is MIT.

## Install

```bash
composer require laranail/otp
```

The package resolves from GitHub, not Packagist; [Installation](docs/installation.md) lists the
repositories to add first.

## Quick start guide and usage

### Getting started

1. Make sure the application has an `APP_KEY`; codes and secrets are protected with it.
2. Create the tables: `php artisan migrate`. The package loads its migrations itself.
3. Install `illuminate/notifications` and `illuminate/mail` if codes go out by mail.
4. Check the setup: `php artisan laranail::otp.doctor`.

### Usage

```php
use Simtabi\Laranail\Otp\Facades\Otp;

Otp::code()->for($user)->purpose('login')->via('mail')->to($user->email)->send();

Otp::verify($user, 'login')->code($request->string('code'))->passes();   // true once; codes are single-use
```

```blade
<x-laranail-otp::form action="{{ route('otp.verify') }}" />
```

The full walkthrough is in [Getting started](docs/getting-started.md); everything else is in the
[Documentation](#documentation) index.

## <a name="documentation"></a>Documentation

### Guides

- [Installation](docs/installation.md) — requirements, repositories, tables, publish tags
- [Getting started](docs/getting-started.md) — send, check, add the form, authenticator and recovery codes
- [Configuration](docs/configuration.md) — every setting under `laranail.otp`
- [Architecture](docs/architecture.md) — how codes are stored, consumed and limited, and why
- [Upgrading](docs/upgrading.md) — from 0.1.x
- [Release](docs/release.md) — how a version is cut

### Reference

- [`Otp` manager](docs/tools/otp-manager.md) — fluent builders, subjects, `Otp::fake()`
- [Authenticator apps and TOTP](docs/tools/totp.md) — enrol, confirm, verify, app registry
- [Recovery codes](docs/tools/recovery-codes.md) — hashed and reversible strategies
- [Magic links](docs/tools/magic-links.md) — signed, expiring, single-use
- [Delivery channels](docs/tools/channels.md) — mail, log and your own
- [Limits](docs/tools/limits.md) — cooldown, send ceiling, verify lockout
- [Dev and demo mode](docs/tools/dev-and-demo-mode.md) — sandbox, fixed code, middleware
- [Events and security alerts](docs/tools/events-and-alerts.md) — what is dispatched and when
- [Cleanup](docs/tools/cleanup.md) — the prune command
- [Doctor command](docs/tools/doctor.md) — eight setup checks, `--strict` for deploys
- [Blade components](docs/tools/blade-components.md) — `input` and its four looks, `field`, `form`, `resend`, `qr`, `recovery-codes`, `challenge`, `styles`, `scripts`
- [JavaScript module](docs/tools/javascript.md) — controller, mounting, the Alpine engine, WebOTP, events
- [Rules and form requests](docs/tools/rules-and-requests.md) — `OtpFormat`, `ValidOtp`, `VerifyOtpRequest`, `SendOtpRequest`
- [`OtpService`](docs/tools/otp-service.md) — the 0.1.x service (deprecated)
- [`Otp` model](docs/tools/otp-model.md) — columns, scope, pruning

### Recipes

- [Limit code requests](docs/recipes/limit-code-requests.md) — rate-limit sends alongside the attempt limit
- [Use the Alpine engine](docs/recipes/alpine-engine.md) — switch one field or the whole application to Alpine

## Contributing & security

Run `composer test`, `composer lint`, `composer phpstan` and `npm install && npm test` before opening a pull request. Report
vulnerabilities as described in [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
