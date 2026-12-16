<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A recovery code was accepted. The event names the owner and how many remain, never the code.
 */
final readonly class RecoveryCodeUsed
{
    public function __construct(public string $ownerType, public string $ownerId, public int $remaining) {}
}
