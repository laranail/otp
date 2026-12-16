<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Doctor;

final readonly class Finding
{
    public function __construct(public string $check, public Severity $severity, public string $message) {}
}
