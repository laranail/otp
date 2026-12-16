<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Rules;

use Closure;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The code has the right length and characters for the configured style, however it was typed
 * (spaces, hyphens, lower case). Shape only: it does not check, or consume, a code.
 */
final readonly class OtpFormat implements ValidationRule
{
    public function __construct(private CodeStore $store) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->store->isWellFormed($value)) {
            $fail('laranail/otp::validation.invalid')->translate();
        }
    }
}
