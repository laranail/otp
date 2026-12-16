<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A code could not be delivered. `reason` is a `Delivery\DeliveryFailure` value, never a transport's own text.
 */
final readonly class CodeDeliveryFailed
{
    public function __construct(
        public string $channel,
        public string $purpose,
        public string $subject,
        public string $reason,
    ) {}
}
