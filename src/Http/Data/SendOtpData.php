<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Data;

final readonly class SendOtpData
{
    public function __construct(public string $subject, public string $purpose, public string $channel, public string $destination) {}
}
