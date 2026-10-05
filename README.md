# Laravel OTP

`laranail/otp` is a Laravel package for generating, storing, and validating one-time passwords backed by Eloquent.

The package stores OTP tokens encrypted at rest, invalidates them on successful use, and supports automatic pruning of expired records through Laravel's `Prunable` model support.

The package is managed by `Simtabi\Laranail\Otp\Services\OtpService` and exposed through the `Otp` facade alias.

## Requirements

| Version | PHP          | Laravel    |
|---------|--------------|------------|
| 1.x     | 8.4.x, 8.5.x | 13.x       |

## Installation

```bash
composer require laranail/otp
```

## Quick start guide and usage

### Getting started

1. The package loads its migration automatically, so run it to create the `otps` table:
   `php artisan migrate`.
2. Optionally tune the defaults in `.env` (shown with their default values):

   ```dotenv
   OTP_LENGTH=6
   OTP_VALIDITY=10
   OTP_CHARACTERS=0123456789
   ```

### Usage

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$otp = Otp::generate('amara@example.com');   // send $otp->token to the user

Otp::validate('amara@example.com', $otp->token);   // true
Otp::validate('amara@example.com', $otp->token);   // false: tokens are single-use
```

Reuse the matching validation rules in a request validator:

```php
Validator::make($input, [
    'identifier' => ['required', 'string'],
    'otp'        => Otp::getOtpValidationRules(),
]);
```

The full walkthrough is in [Usage](#usage-reference); everything else is in this README until a `docs/` tree exists.

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=laranail::otp-config --provider="Simtabi\Laranail\Otp\Providers\OtpServiceProvider"
```

The package configuration lives in `config/laranail/otp.php`.

The service provider merges the `otp` config, registers the `otp` singleton, loads package migrations, and publishes the config file and migrations when running in console mode.

```php
return [
    'length' => env('OTP_LENGTH', 6),

    'validity' => env('OTP_VALIDITY', 10),

    'characters' => env('OTP_CHARACTERS', '0123456789'),
];
```

## Environment Variables

```dotenv
OTP_LENGTH=6
OTP_VALIDITY=10
OTP_CHARACTERS=0123456789
```

## Migrations

The package loads its migrations automatically. You can also publish them into your application:

```bash
php artisan vendor:publish --tag=laranail::otp-migrations --provider="Simtabi\Laranail\Otp\Providers\OtpServiceProvider"
```

This creates the `otps` table with:

- `identifier`
- `token`
- `expires_at`
- timestamps

## <a name="usage-reference"></a>Usage

Generate an OTP for an identifier such as an email address or phone number:

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$otp = Otp::generate('user@example.com');

$otp->identifier;
$otp->token;
$otp->expires_at;
```

Validate an OTP. Valid tokens are single-use and are deleted immediately after successful validation:

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$isValid = Otp::validate('user@example.com', '123456');

if (! $isValid) {
    return;
}
```

Resolve the service directly when you do not want to use the facade:

```php
$otp = app('laranail.otp')->generate('user@example.com');
```

> The bare `otp` container key is a deprecated alias of `laranail.otp`. It still resolves the same
> instance, and may be removed in the next minor after 0.1.

## Validation Rules

You can reuse the package validation rules in form requests or controllers:

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$rules = Otp::getOtpValidationRules();

// ['required', 'string', 'min:6', 'max:6']
```

Example in a request validator:

```php
Validator::make($input, [
    'identifier' => ['required', 'string'],
    'otp'        => Otp::getOtpValidationRules(),
]);
```

## Model Behavior

The package model is `Simtabi\Laranail\Otp\Models\Otp`.

It provides:

- encrypted `token` storage
- an `active()` scope for non-expired tokens
- an `invalidate()` helper that deletes the token
- `Prunable` support for deleting expired rows

Prune expired OTPs with Laravel's prune command:

```bash
php artisan model:prune --model="Simtabi\Laranail\Otp\Models\Otp"
```

## Failure Handling

`Otp::validate($identifier, $token)` returns `false` when:

- the identifier has no active token
- the token does not match
- the token has already expired
- the token has already been consumed

## Testing

```bash
composer test
```

## License

This is a private proprietary package.
