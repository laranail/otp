# laranail/otp

> One-time codes for Laravel, stored as keyed hashes, consumed atomically and limited by attempts.

Requires PHP 8.4 or 8.5 and Laravel 13; this is the 0.1.x line.

The repository is currently private and not listed on Packagist, so it carries no registry badge; its
docs live in [`docs/`](docs/). The licence is MIT.

## Install

```bash
composer require laranail/otp
```

The package resolves from GitHub, not Packagist; [Installation](docs/installation.md) lists the
repositories to add first.

## Quick start guide and usage

### Getting started

1. Make sure the application has an `APP_KEY`; codes are hashed with it.
2. Create the table: `php artisan migrate`. The package loads its two migrations itself.
3. Optionally tune the defaults in `.env` (shown with their default values):

   ```dotenv
   OTP_LENGTH=6
   OTP_VALIDITY=10
   OTP_CHARACTERS=0123456789
   OTP_MAX_ATTEMPTS=5
   ```

### Usage

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$otp = Otp::generate('amara@example.com');   // send $otp->token to the user

Otp::validate('amara@example.com', $otp->token);   // true
Otp::validate('amara@example.com', $otp->token);   // false: codes are single-use
```

The full walkthrough is in [Getting started](docs/getting-started.md); everything else is in the
[Documentation](#documentation) index.

## <a name="documentation"></a>Documentation

### Guides

- [Installation](docs/installation.md) — requirements, repositories, migrations
- [Getting started](docs/getting-started.md) — issue, send and check a code
- [Configuration](docs/configuration.md) — length, lifetime, characters and attempts
- [Architecture](docs/architecture.md) — why codes are hashed, consumed in one delete and limited
- [Release](docs/release.md) — how a version is cut

### Reference

- [`Otp` manager](docs/tools/otp-manager.md) — fluent builders, subjects, `Otp::fake()`
- [Doctor command](docs/tools/doctor.md) — eight setup checks, `--strict` for deploys
- [Blade components](docs/tools/blade-components.md) — `input`, `form`, `resend`, `qr`, `recovery-codes`, `challenge`
- [JavaScript module](docs/tools/javascript.md) — controller, mounting, WebOTP, events
- [Rules and form requests](docs/tools/rules-and-requests.md) — `OtpFormat`, `ValidOtp`, `VerifyOtpRequest`, `SendOtpRequest`
- [`OtpService`](docs/tools/otp-service.md) — `generate`, `validate`, `getOtpValidationRules`
- [`Otp` model](docs/tools/otp-model.md) — columns, scope, pruning

### Recipes

- [Limit code requests](docs/recipes/limit-code-requests.md) — rate-limit sends alongside the attempt limit

## Contributing & security

Run `composer test`, `composer lint` and `composer phpstan` before opening a pull request. Report
vulnerabilities as described in [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
