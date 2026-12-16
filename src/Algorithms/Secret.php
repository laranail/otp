<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

use LogicException;
use SensitiveParameter;

/**
 * A shared secret for HOTP or TOTP. It never appears in debug output and cannot be serialised.
 */
final class Secret
{
    private function __construct(#[SensitiveParameter] private readonly string $bytes) {}

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['bytes' => '[redacted]'];
    }

    public function __serialize(): array
    {
        throw new LogicException(message: 'A one-time password secret must not be serialised; store its base32 form encrypted instead.');
    }

    public static function generate(Algorithm $algorithm = Algorithm::Sha1): self
    {
        return new self(random_bytes($algorithm->keyLength()));
    }

    public static function fromBase32(#[SensitiveParameter] string $encoded): self
    {
        return new self(Base32::decode($encoded));
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function base32(): string
    {
        return Base32::encode($this->bytes);
    }
}
