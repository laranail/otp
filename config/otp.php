<?php

declare(strict_types=1);

return [
    'length' => env(key: 'OTP_LENGTH', default: 6),

    'validity' => env(key: 'OTP_VALIDITY', default: 10),

    'characters' => env(key: 'OTP_CHARACTERS', default: '0123456789'),
];
