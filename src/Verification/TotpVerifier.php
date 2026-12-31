<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Verification;

use SensitiveParameter;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Replay\CacheReplayGuard;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;

/**
 * Checks a time-based code and refuses to accept the same step twice for one subject.
 *
 * Only a code that is right claims a step, so a wrong guess cannot lock the genuine code out.
 */
final readonly class TotpVerifier
{
    public function __construct(private Totp $totp, private ReplayGuard $guard) {}

    public function verify(string $subject, #[SensitiveParameter] string $key, #[SensitiveParameter] string $code, ?int $time = null, int $window = 1): bool
    {
        $step = $this->totp->verify($key, $code, $time, $window);

        if ($step === null) {
            return false;
        }

        // A code stays acceptable for the whole window, so its claim must be remembered that long.
        $guard = $this->guard instanceof CacheReplayGuard
            ? $this->guard->lasting((2 * max(0, $window) + 1) * $this->totp->period)
            : $this->guard;

        return $guard->claim($subject, $step);
    }
}
