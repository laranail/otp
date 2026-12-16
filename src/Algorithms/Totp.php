<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Support\Carbon;

/**
 * Time-based one-time passwords, RFC 6238: HOTP over `floor(time / period)`.
 */
final readonly class Totp
{
    private Hotp $hotp;

    public function __construct(
        public Algorithm $algorithm = Algorithm::Sha1,
        public int $digits = 6,
        public int $period = 30,
    ) {
        if ($this->period < 1) {
            throw new InvalidArgumentException(message: 'The period must be at least one second.');
        }

        $this->hotp = new Hotp(algorithm: $this->algorithm, digits: $this->digits);
    }

    public function at(#[SensitiveParameter] string $key, int $timestamp): string
    {
        return $this->hotp->generate($key, intdiv($timestamp, $this->period));
    }

    /**
     * The time step the code matches within `$window` steps either side of `$time`, or null.
     *
     * `$time` defaults to the framework clock. A caller that must refuse a code twice stores the
     * returned step and rejects any step at or below it.
     */
    public function verify(#[SensitiveParameter] string $key, #[SensitiveParameter] string $code, ?int $time = null, int $window = 1): ?int
    {
        $current = intdiv($time ?? Carbon::now()->getTimestamp(), $this->period);
        $window = max(0, $window);
        $first = max(0, $current - $window);

        return $this->hotp->verify($key, $code, counter: $first, lookAhead: $current + $window - $first);
    }
}
