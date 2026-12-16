<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Data;

use SensitiveParameter;

final readonly class VerifyOtpData
{
    public function __construct(public string $subject, public string $purpose, #[SensitiveParameter] public string $code) {}

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['subject' => $this->subject, 'purpose' => $this->purpose, 'code' => '[redacted]'];
    }
}
