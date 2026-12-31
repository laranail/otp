<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Contracts;

/**
 * Remembers which time steps a subject has already used, so a code is accepted once (RFC 6238 section 5.2).
 */
interface ReplayGuard
{
    /**
     * Record the step for the subject. False when it was already recorded and has not expired.
     *
     * The check and the record are one atomic operation, so two requests with the same code cannot both pass.
     * An implementation must remember a claim for as long as the code can still be accepted, which is
     * `(2 * window + 1) * period` seconds.
     */
    public function claim(string $subject, int $step): bool;
}
