<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use DateTimeImmutable;
use SensitiveParameter;

/**
 * What a send returns. The plain code is there only when the builder asked to `reveal()` it.
 */
final readonly class IssuedCode
{
    public function __construct(
        public string $channel,
        public string $destinationHint,
        public DateTimeImmutable $expiresAt,
        #[SensitiveParameter]
        public ?string $code = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['channel' => $this->channel, 'destinationHint' => $this->destinationHint, 'expiresAt' => $this->expiresAt, 'code' => $this->code === null ? null : '[redacted]'];
    }
}
