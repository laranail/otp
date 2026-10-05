<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Facades;

use Illuminate\Support\Facades\Facade;
use Simtabi\Laranail\Otp\Providers\OtpServiceProvider;

class Otp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return OtpServiceProvider::BINDING;
    }
}
