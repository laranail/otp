<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A limit refused a request. It names the kind and the wait, and neither the destination nor the subject.
 */
final readonly class CodeRateLimited
{
    public function __construct(public string $kind, public int $retryAfter) {}
}
