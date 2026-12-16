<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Events;

/**
 * A code was handed to a channel. The destination is the masked hint, never the address or number,
 * and there is no code: an event an application logs must not start retaining either.
 */
final readonly class CodeSent
{
    public function __construct(
        public string $channel,
        public string $purpose,
        public string $destinationHint,
        public string $subject,
    ) {}
}
