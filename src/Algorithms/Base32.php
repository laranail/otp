<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

use SensitiveParameter;
use InvalidArgumentException;

/**
 * RFC 4648 base32, the encoding authenticator apps use for secrets.
 */
final class Base32
{
    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Encode without padding, which is what an `otpauth://` URI carries.
     */
    public static function encode(#[SensitiveParameter] string $bytes): string
    {
        $bits = '';

        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';

        foreach (str_split($bits, 5) as $chunk) {
            $encoded .= self::ALPHABET[(int) bindec(str_pad($chunk, 5, '0'))];
        }

        return $encoded;
    }

    /**
     * Decode what a person may have typed: any case, with spaces, hyphens or `=` padding.
     */
    public static function decode(#[SensitiveParameter] string $encoded): string
    {
        $clean = strtoupper(preg_replace('/[\s\-=]+/', '', $encoded) ?? '');

        if (preg_match('/^[A-Z2-7]*$/', $clean) !== 1) {
            throw new InvalidArgumentException(message: 'The value is not valid base32.');
        }

        $bits = '';

        foreach (str_split($clean) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';

        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr((int) bindec($chunk) & 0xFF);
            }
        }

        return $bytes;
    }
}
