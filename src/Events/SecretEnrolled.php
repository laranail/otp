<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * An authenticator secret was enrolled (not yet confirmed). It names the owner and the secret's row, never the secret.
 */
final readonly class SecretEnrolled
{
    public function __construct(public string $ownerType, public string $ownerId, public int $secretId, public string $type) {}
}
