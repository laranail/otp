<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Facades;

use Illuminate\Support\Facades\Facade;

class Otp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'otp';
    }
}
