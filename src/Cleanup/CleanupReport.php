<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Cleanup;

/**
 * How many rows a cleanup removed, or would remove.
 */
final readonly class CleanupReport
{
    public function __construct(public int $otps = 0, public int $recoveryCodes = 0, public int $secrets = 0) {}

    public function total(): int
    {
        return $this->otps + $this->recoveryCodes + $this->secrets;
    }
}
