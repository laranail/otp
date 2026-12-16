<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

/**
 * The HMAC hash a one-time password is computed with (RFC 4226 uses SHA-1; RFC 6238 adds SHA-256 and SHA-512).
 */
enum Algorithm: string
{
    case Sha1 = 'sha1';
    case Sha256 = 'sha256';
    case Sha512 = 'sha512';

    /**
     * The secret length in bytes RFC 6238 uses with this hash, and the length a new secret gets.
     *
     * @return int<1, max>
     */
    public function keyLength(): int
    {
        return match ($this) {
            self::Sha1   => 20,
            self::Sha256 => 32,
            self::Sha512 => 64,
        };
    }

    /**
     * The name an `otpauth://` URI carries for it.
     */
    public function uriName(): string
    {
        return strtoupper($this->value);
    }
}
