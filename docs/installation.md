# Installation

Add `laranail/otp` to a Laravel application and create its tables.

## Requirements

| Package | PHP | Laravel |
|---|---|---|
| 0.4.x | 8.4, 8.5 | 13.x |
| 0.3.x | 8.4, 8.5 | 13.x |
| 0.2.x | 8.4, 8.5 | 13.x |

The application must have an `APP_KEY`. Codes, links and recovery codes are stored as keyed hashes made with it, and authenticator secrets are encrypted with it. `php artisan laranail::otp.doctor` checks this and the rest of the setup.

## Install

The package resolves from GitHub, not Packagist. Add the repositories to the application's `composer.json`, then require it:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/laranail/otp" },
    { "type": "vcs", "url": "https://github.com/laranail/package-tools" }
]
```

```bash
composer require laranail/otp
```

The service provider and the `Otp` facade are discovered automatically. For delivery by mail also install `illuminate/notifications` and `illuminate/mail`; both are suggested, not required.

## Create the tables

The package loads its migrations itself:

```bash
php artisan migrate
```

| Table | Holds | Skip with |
|---|---|---|
| `otps` | delivered codes and magic links (`create_otps_table`, then `update_otps_table_add_attempts`) | |
| `otp_secrets` | authenticator secrets | `OTP_SECRETS_MIGRATE=false` |
| `otp_recovery_codes` | recovery codes | `OTP_RECOVERY_MIGRATE=false` |

The migrations use plain columns. The suite runs them on SQLite by default, and the whole suite, including a rollback and re-migrate of every table, was also run against MySQL 8.0 and PostgreSQL 16 on 2026-12-16 (262 tests each). To repeat it, set `DB_CONNECTION` to `mysql` or `pgsql` with `DB_HOST`, `DB_PORT`, `DB_DATABASE` and `DB_USERNAME` (and `DB_PASSWORD` if needed) and run `vendor/bin/pest --no-coverage` serially: a real server keeps its tables between tests, so `--parallel` would share one database, and each test starts with `db:wipe`. An application that published 0.1.0's `create_otps_table` into its own `database/migrations` should publish the new migrations too, or the package's copy of `create_otps_table` will try to create the table again.

## Publish

| Tag | Copies |
|---|---|
| `laranail::otp-config` | `config/laranail/otp.php` |
| `laranail::otp-migrations` | the migrations |
| `laranail::otp-assets` | `otp.css` and `otp.js` to `public/vendor/laranail/otp/` |

```bash
php artisan vendor:publish --tag=laranail::otp-config
```

Views and translations (both in the `laranail/otp` namespace) publish under `laranail::otp-views` and `laranail::otp-translations` if you want to change them.

## Check the setup

```bash
php artisan laranail::otp.doctor
```

See [Doctor command](tools/doctor.md).

---

[← Docs index](../README.md#documentation)
