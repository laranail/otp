<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A delivered code was right and is now used up. No code is carried.
 */
final readonly class CodeVerified
{
    public function __construct(public string $purpose, public string $subject) {}
}
