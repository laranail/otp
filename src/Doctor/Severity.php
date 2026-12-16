<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Doctor;

enum Severity: string
{
    case Fail = 'fail';
    case Warn = 'warn';
}
