<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Apps;

use InvalidArgumentException;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;

/**
 * What one authenticator app will read from a setup code.
 *
 * Some apps ignore the algorithm, digits and period in the `otpauth://` URI and always use
 * SHA-1, 6 digits and 30 seconds. A secret enrolled with other values then produces codes the
 * app cannot match. Declaring the app lets enrolment refuse the mismatch up front.
 */
final readonly class AuthenticatorApp
{
    /**
     * @param list<Algorithm> $algorithms
     * @param list<int> $digits
     * @param list<int>|null $periods null means any period
     */
    public function __construct(
        public string $key,
        public string $name,
        public array $algorithms,
        public array $digits,
        public ?array $periods = null,
        public string $note = '',
    ) {
        if ($key === '' || $name === '' || $algorithms === [] || $digits === [] || $periods === []) {
            throw new InvalidArgumentException(message: 'An authenticator app needs a key, a name, and at least one algorithm, digit count and period.');
        }
    }

    public function supports(Algorithm $algorithm, int $digits, int $period): bool
    {
        return $this->problem($algorithm, $digits, $period) === null;
    }

    /**
     * Why the settings do not suit this app, or null when they do.
     */
    public function problem(Algorithm $algorithm, int $digits, int $period): ?string
    {
        if (! in_array($algorithm, $this->algorithms, true)) {
            return "{$this->name} does not support {$algorithm->value}.";
        }

        if (! in_array($digits, $this->digits, true)) {
            return "{$this->name} does not support {$digits}-digit codes.";
        }

        if ($this->periods !== null && ! in_array($period, $this->periods, true)) {
            return "{$this->name} does not support a {$period}-second period.";
        }

        return null;
    }
}
