<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * An owner's recovery codes were replaced by a new set.
 */
final readonly class RecoveryCodesRegenerated
{
    public function __construct(public string $ownerType, public string $ownerId, public int $count) {}
}
