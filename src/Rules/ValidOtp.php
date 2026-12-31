<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Rules;

use Closure;
use Stringable;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Contracts\Otp;
use Simtabi\Laranail\Otp\Limits\RateLimited;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The code is right, and it is used up by being checked. Put it last in the list: a rule that
 * fails after it has already consumed the code. A wrong, expired, used, missing or locked-out
 * code all fail with the same message.
 */
final readonly class ValidOtp implements ValidationRule
{
    /**
     * @param Closure(string): bool $check
     */
    private function __construct(private Closure $check) {}

    /**
     * A delivered code for a subject and purpose.
     */
    public static function code(Authenticatable|Stringable|string $subject, string $purpose = 'default'): self
    {
        return new self(static fn (string $code): bool => app(Otp::class)->verify($subject, $purpose)->code($code)->passes());
    }

    /**
     * An authenticator-app code for a user model.
     */
    public static function totp(Model $owner): self
    {
        return new self(static fn (string $code): bool => app(Otp::class)->totp()->verify($owner, $code));
    }

    /**
     * A recovery code for a user model.
     */
    public static function recovery(Model $owner): self
    {
        return new self(static fn (string $code): bool => app(Otp::class)->recovery()->consume($owner, $code));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $passes = is_string($value) && $value !== '' && ($this->check)($value);
        } catch (RateLimited) {
            $passes = false;
        }

        if (! $passes) {
            $fail('laranail/otp::validation.invalid')->translate();
        }
    }

}
