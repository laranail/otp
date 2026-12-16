<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Simtabi\Laranail\Otp\Secrets\SecretManager;

/**
 * Enrols and checks an authenticator-app secret for a user model.
 */
final readonly class TotpBuilder
{
    public function __construct(
        private SecretManager $secrets,
        private Algorithm $algorithm = Algorithm::Sha1,
        private int $digits = 6,
        private int $period = 30,
        private int $window = 1,
    ) {}

    public function digits(int $digits): self
    {
        if ($digits < 6 || $digits > 8) {
            throw new InvalidArgumentException(message: 'An authenticator code has 6 to 8 digits.');
        }

        return new self($this->secrets, $this->algorithm, $digits, $this->period, $this->window);
    }

    public function period(int $seconds): self
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException(message: 'A period must be at least one second.');
        }

        return new self($this->secrets, $this->algorithm, $this->digits, $seconds, $this->window);
    }

    public function algorithm(Algorithm|string $algorithm): self
    {
        return new self($this->secrets, is_string($algorithm) ? Algorithm::from($algorithm) : $algorithm, $this->digits, $this->period, $this->window);
    }

    public function window(int $steps): self
    {
        if ($steps < 0 || $steps > 5) {
            throw new InvalidArgumentException(message: 'The window is 0 to 5 steps either side.');
        }

        return new self($this->secrets, $this->algorithm, $this->digits, $this->period, $steps);
    }

    public function enroll(Model $owner, ?string $label = null): OtpSecret
    {
        return $this->secrets->enroll($owner, $label, $this->algorithm, $this->digits, $this->period);
    }

    public function confirm(OtpSecret $secret, #[SensitiveParameter] string $code, ?int $time = null): bool
    {
        return $this->secrets->confirm($secret, $code, $time, $this->window);
    }

    public function verify(Model $owner, #[SensitiveParameter] string $code, ?int $time = null): bool
    {
        return $this->secrets->verify($owner, $code, $time, $this->window);
    }
}
