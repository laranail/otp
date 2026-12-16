<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Algorithms\KeyUri;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApp;
use Simtabi\Laranail\Otp\Secrets\SecretManager;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApps;

/**
 * Enrols and checks an authenticator-app secret for a user model.
 */
final readonly class TotpBuilder
{
    public function __construct(
        private SecretManager $secrets,
        private AuthenticatorApps $apps,
        private Algorithm $algorithm = Algorithm::Sha1,
        private int $digits = 6,
        private int $period = 30,
        private int $window = 1,
        private ?AuthenticatorApp $app = null,
    ) {}

    /**
     * Enrol for one authenticator app: `enroll()` then refuses settings that app would not honour.
     */
    public function forApp(AuthenticatorApp|string $app): self
    {
        $resolved = $app instanceof AuthenticatorApp ? $app : ($this->apps->get($app) ?? throw new InvalidArgumentException(message: "No authenticator app is registered as [{$app}]."));

        return $this->with(app: $resolved);
    }

    /**
     * The setup URI an app scans, built from the settings the secret was enrolled with.
     */
    public function uri(OtpSecret $secret, string $account, string $issuer): string
    {
        return KeyUri::totp($secret->key(), $account, $issuer, $secret->digits, $secret->period, $secret->algorithm);
    }

    public function digits(int $digits): self
    {
        if ($digits < 6 || $digits > 8) {
            throw new InvalidArgumentException(message: 'An authenticator code has 6 to 8 digits.');
        }

        return $this->with(digits: $digits);
    }

    public function period(int $seconds): self
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException(message: 'A period must be at least one second.');
        }

        return $this->with(period: $seconds);
    }

    public function algorithm(Algorithm|string $algorithm): self
    {
        return $this->with(algorithm: is_string($algorithm) ? Algorithm::from($algorithm) : $algorithm);
    }

    public function window(int $steps): self
    {
        if ($steps < 0 || $steps > 5) {
            throw new InvalidArgumentException(message: 'The window is 0 to 5 steps either side.');
        }

        return $this->with(window: $steps);
    }

    public function enroll(Model $owner, ?string $label = null): OtpSecret
    {
        $problem = $this->app?->problem($this->algorithm, $this->digits, $this->period);

        if ($problem !== null) {
            throw new InvalidArgumentException(message: $problem);
        }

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

    private function with(
        ?Algorithm $algorithm = null,
        ?int $digits = null,
        ?int $period = null,
        ?int $window = null,
        ?AuthenticatorApp $app = null,
    ): self {
        return new self(
            $this->secrets,
            $this->apps,
            $algorithm ?? $this->algorithm,
            $digits ?? $this->digits,
            $period ?? $this->period,
            $window ?? $this->window,
            $app ?? $this->app,
        );
    }
}
