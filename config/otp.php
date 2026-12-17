<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | OTP Length
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of characters generated for each OTP token.
    | Increase this value when you need longer codes for verification flows.
    | Shorter values are easier to read, but reduce the usable keyspace.
    |
    */
    'length' => env(key: 'OTP_LENGTH', default: 6),

    /*
    |--------------------------------------------------------------------------
    | OTP Validity
    |--------------------------------------------------------------------------
    |
    | This value controls how many minutes each issued OTP remains valid to users.
    | Use shorter windows when you want tighter security for sensitive flows.
    | Longer windows may aid delivery, but they increase the reuse risk.
    |
    */
    'validity' => env(key: 'OTP_VALIDITY', default: 10),

    /*
    |--------------------------------------------------------------------------
    | OTP Characters
    |--------------------------------------------------------------------------
    |
    | Here you may define the character set used when generating each OTP token.
    | The default keeps values numeric, which is usually best for manual entry.
    | Add letters when you need more keyspace and accept input friction.
    |
    */
    'characters' => env(key: 'OTP_CHARACTERS', default: '0123456789'),

    /*
    |--------------------------------------------------------------------------
    | OTP Maximum Attempts
    |--------------------------------------------------------------------------
    |
    | Here you may define how many wrong codes an identifier may submit before
    | its active code is deleted. Without a limit a six-digit code can be found
    | by guessing, so keep this low and ask the user to request a new code.
    |
    */
    'max_attempts' => env(key: 'OTP_MAX_ATTEMPTS', default: 5),

    /*
    |--------------------------------------------------------------------------
    | Table and Connection
    |--------------------------------------------------------------------------
    |
    | Where delivered codes and magic links are kept. Name a table that already
    | holds them, with the same columns, to keep it instead of migrating rows.
    | A null connection is the application's default.
    |
    */
    'table'      => env(key: 'OTP_TABLE', default: 'otps'),
    'connection' => env(key: 'OTP_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Authenticator Secrets
    |--------------------------------------------------------------------------
    |
    | Time-based and counter-based secrets are stored encrypted in this table.
    | Set migrate to false when the application keeps its secrets elsewhere, so
    | the package neither creates nor publishes the table.
    |
    */
    'secrets' => [
        'table'   => env(key: 'OTP_SECRETS_TABLE', default: 'otp_secrets'),
        'migrate' => env(key: 'OTP_SECRETS_MIGRATE', default: true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dev And Demo Mode
    |--------------------------------------------------------------------------
    |
    | driver: off, dev, demo, or auto (follow laranail/demo-mode when installed).
    | In dev and demo nothing is delivered: messages are captured in an outbox.
    | In dev, the laranail-otp-expose middleware shows the last code in a header.
    | In demo, fixed_code is accepted for any identifier, so choose one that is
    | published to visitors and protects nothing. A sandbox is only honoured in
    | the listed environments; anywhere else, including production, it reads as
    | off. Set fixed_code from the environment, never in a committed file.
    |
    */
    'mode' => [
        'driver'       => env(key: 'OTP_MODE', default: 'off'),
        'environments' => ['local', 'testing', 'demo', 'staging'],
        'fixed_code'   => env(key: 'OTP_FIXED_CODE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cleanup
    |--------------------------------------------------------------------------
    |
    | php artisan laranail::otp.prune removes codes and links expired for more
    | than grace_minutes, recovery codes used more than recovery_days ago, and
    | authenticator enrolments left unconfirmed for more than unconfirmed_hours.
    | Set schedule to true to run it daily through Laravel's scheduler.
    |
    */
    'cleanup' => [
        'grace_minutes'     => env(key: 'OTP_CLEANUP_GRACE_MINUTES', default: 60),
        'recovery_days'     => env(key: 'OTP_CLEANUP_RECOVERY_DAYS', default: 30),
        'unconfirmed_hours' => env(key: 'OTP_CLEANUP_UNCONFIRMED_HOURS', default: 24),
        'schedule'          => env(key: 'OTP_CLEANUP_SCHEDULE', default: false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Alerts
    |--------------------------------------------------------------------------
    |
    | When enabled, an owner (a notifiable model) is told when a recovery code is
    | used, recovery codes are replaced, or an authenticator is added or removed.
    | Off by default, and always silent in dev and demo mode.
    |
    */
    'alerts' => [
        'enabled'  => env(key: 'OTP_ALERTS', default: false),
        'channels' => ['mail'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | cooldown: seconds before the same destination may be sent another code.
    | send_max per send_window: codes per destination. verify_max per
    | verify_window: wrong codes per subject before it is locked out. A zero
    | turns that limit off; enabled turns all of them off.
    |
    */
    'limits' => [
        'enabled'       => env(key: 'OTP_LIMITS_ENABLED', default: true),
        'cooldown'      => env(key: 'OTP_LIMITS_COOLDOWN', default: 60),
        'send_max'      => env(key: 'OTP_LIMITS_SEND_MAX', default: 5),
        'send_window'   => env(key: 'OTP_LIMITS_SEND_WINDOW', default: 3600),
        'verify_max'    => env(key: 'OTP_LIMITS_VERIFY_MAX', default: 10),
        'verify_window' => env(key: 'OTP_LIMITS_VERIFY_WINDOW', default: 900),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery
    |--------------------------------------------------------------------------
    |
    | The mail channel is registered whenever Laravel's notifications are
    | installed. The log channel writes the code itself to the log, so it is off
    | unless you turn it on, and only for development.
    |
    */
    'delivery' => [
        'log' => env(key: 'OTP_DELIVERY_LOG', default: false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Recovery Codes
    |--------------------------------------------------------------------------
    |
    | Single-use codes for an owner who has lost their authenticator. The hashed
    | strategy keeps nothing readable; reversible also keeps an encrypted copy so
    | the unused codes can be shown again. Set migrate to false when the
    | application stores its recovery codes elsewhere.
    |
    */
    'recovery' => [
        'strategy' => env(key: 'OTP_RECOVERY_STRATEGY', default: 'hashed'),
        'count'    => env(key: 'OTP_RECOVERY_COUNT', default: 8),
        'length'   => env(key: 'OTP_RECOVERY_LENGTH', default: 10),
        'group'    => env(key: 'OTP_RECOVERY_GROUP', default: 5),
        'table'    => env(key: 'OTP_RECOVERY_TABLE', default: 'otp_recovery_codes'),
        'migrate'  => env(key: 'OTP_RECOVERY_MIGRATE', default: true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Browser Engine
    |--------------------------------------------------------------------------
    |
    | Which script drives the Blade input components. 'vanilla' uses the dependency-free
    | otp.js module; 'alpine' renders Alpine directives for an application that already
    | runs Alpine and registers the plugin. A component's own `engine` prop wins.
    | `size` (sm, md, lg) and `theme` (outline, filled, underline, pill) set the look of every
    | input; each can also be given as a prop on one component.
    |
    */
    'ui' => [
        'engine' => env(key: 'OTP_ENGINE', default: 'vanilla'),
        'size'   => env(key: 'OTP_SIZE', default: 'md'),
        'theme'  => env(key: 'OTP_THEME', default: 'outline'),
    ],
];
