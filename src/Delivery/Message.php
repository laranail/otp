<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use SensitiveParameter;

/**
 * What a channel is asked to deliver. The destination is passed in, not read from a user, so a
 * channel works for an address the account does not own yet.
 */
final readonly class Message
{
    public function __construct(
        public string $destination,
        #[SensitiveParameter]
        public string $code,
        public int $expiresInMinutes,
        public string $purpose,
        public string $subject = '',
    ) {}

    /**
     * @return array<string, string|int>
     */
    public function __debugInfo(): array
    {
        return [
            'destination'      => Mask::destination($this->destination),
            'code'             => '[redacted]',
            'expiresInMinutes' => $this->expiresInMinutes,
            'purpose'          => $this->purpose,
            'subject'          => $this->subject,
        ];
    }
}
