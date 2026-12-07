# Installation

How to add `laranail/otp` to a Laravel application and create its table.

## Requirements

| Package | PHP | Laravel |
|---|---|---|
| 0.1.x | 8.4, 8.5 | 13.x |

The application must have an `APP_KEY`: stored codes are a keyed hash made with it, and the service
refuses to issue codes without one.

## Install

The package is private and resolves from GitHub, not Packagist. Add the repositories to the
application's `composer.json`, then require it:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/laranail/otp" },
    { "type": "vcs", "url": "https://github.com/laranail/package-tools" }
]
```

```bash
composer require laranail/otp
```

The service provider and the `Otp` facade alias are discovered automatically.

## Create the table

The package loads its migrations itself, so running them is enough:

```bash
php artisan migrate
```

This runs two migrations, in order: `create_otps_table` (`identifier`, `token`, `expires_at`,
timestamps) and `update_otps_table_add_attempts` (adds `attempts`). An application that ran the package's
own migrations for an earlier version gets only the second one. One that published 0.1.0's
`create_otps_table` into its own `database/migrations` should publish the new migration too, or
the package's copy of `create_otps_table` will try to create the table again.

To keep copies in the application instead, publish them:

```bash
php artisan vendor:publish --tag=laranail::otp-migrations --provider="Simtabi\Laranail\Otp\Providers\OtpServiceProvider"
```

---

[← Docs index](../README.md#documentation)
