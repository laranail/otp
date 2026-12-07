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
    'length' => (int) env(key: 'OTP_LENGTH', default: 6),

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
    'validity' => (int) env(key: 'OTP_VALIDITY', default: 10),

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
    'max_attempts' => (int) env(key: 'OTP_MAX_ATTEMPTS', default: 5),
];
