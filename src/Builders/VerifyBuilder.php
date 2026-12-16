<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use SensitiveParameter;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Codes\CodeStore;

/**
 * Checks a delivered code, with the verify lockout applied around it.
 */
final readonly class VerifyBuilder
{
    public function __construct(
        private CodeStore $store,
        private Limits $limits,
        private string $subject,
        private string $purpose,
        #[SensitiveParameter]
        private string $code = '',
    ) {}

    public function code(#[SensitiveParameter] string $code): self
    {
        return new self($this->store, $this->limits, $this->subject, $this->purpose, $code);
    }

    /**
     * True once for a right code, which is then used up.
     *
     * @throws \Simtabi\Laranail\Otp\Limits\RateLimited while the subject is locked out
     */
    public function passes(): bool
    {
        $lock = $this->purpose . ':' . $this->subject;

        $this->limits->ensureCanVerify($lock);

        if ($this->store->validate($lock, $this->code)) {
            $this->limits->verified($lock);

            return true;
        }

        $this->limits->failedVerify($lock);

        return false;
    }
}
