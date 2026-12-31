<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use SensitiveParameter;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Events\CodeVerified;
use Simtabi\Laranail\Otp\Events\CodeVerificationFailed;

/**
 * Checks a delivered code, with the verify lockout applied around it.
 */
final readonly class VerifyBuilder
{
    public function __construct(
        private CodeStore $store,
        private Limits $limits,
        private Dispatcher $events,
        private string $subject,
        private string $purpose,
        #[SensitiveParameter]
        private string $code = '',
    ) {}

    public function code(#[SensitiveParameter] string $code): self
    {
        return new self($this->store, $this->limits, $this->events, $this->subject, $this->purpose, $code);
    }

    /**
     * True once for a right code, which is then used up.
     *
     * @throws \Simtabi\Laranail\Otp\Limits\RateLimited while the subject is locked out
     */
    public function passes(): bool
    {
        // Codes are filed under `purpose:subject`, and no code is sent with a colon in its
        // purpose, so one here could only read another pair's code.
        if (str_contains($this->purpose, ':')) {
            $this->events->dispatch(new CodeVerificationFailed($this->purpose, $this->subject));

            return false;
        }

        $lock = $this->purpose . ':' . $this->subject;

        // Counted before the comparison, so guesses arriving together cannot exceed the limit.
        $this->limits->reserveVerify($lock);

        if ($this->store->validate($lock, $this->code)) {
            $this->limits->verified($lock);
            $this->events->dispatch(new CodeVerified($this->purpose, $this->subject));

            return true;
        }

        $this->events->dispatch(new CodeVerificationFailed($this->purpose, $this->subject));

        return false;
    }
}
