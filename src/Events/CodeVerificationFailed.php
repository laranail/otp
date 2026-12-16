<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A delivered code was wrong, expired, used or over its attempts: the cases are one answer by design. No code is carried.
 */
final readonly class CodeVerificationFailed
{
    public function __construct(public string $purpose, public string $subject) {}
}
