<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Eloquent;

enum SecretType: string
{
    case Totp = 'totp';
    case Hotp = 'hotp';
}
