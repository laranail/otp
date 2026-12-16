<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

use InvalidArgumentException;

/**
 * The `otpauth://` URI an authenticator app reads from a QR code (Google Authenticator "Key Uri Format").
 */
final class KeyUri
{
    public static function totp(Secret $secret, string $account, string $issuer, int $digits = 6, int $period = 30, Algorithm $algorithm = Algorithm::Sha1): string
    {
        return self::build('totp', $secret, $account, $issuer, $algorithm, $digits) . '&period=' . $period;
    }

    public static function hotp(Secret $secret, string $account, string $issuer, int $counter, int $digits = 6, Algorithm $algorithm = Algorithm::Sha1): string
    {
        return self::build('hotp', $secret, $account, $issuer, $algorithm, $digits) . '&counter=' . $counter;
    }

    private static function build(string $type, Secret $secret, string $account, string $issuer, Algorithm $algorithm, int $digits): string
    {
        if ($account === '' || $issuer === '' || str_contains($account, ':') || str_contains($issuer, ':')) {
            throw new InvalidArgumentException(message: 'The account and issuer must be non-empty and must not contain a colon.');
        }

        return sprintf(
            'otpauth://%s/%s:%s?secret=%s&issuer=%s&algorithm=%s&digits=%d',
            $type,
            rawurlencode($issuer),
            rawurlencode($account),
            $secret->base32(),
            rawurlencode($issuer),
            $algorithm->uriName(),
            $digits,
        );
    }
}
