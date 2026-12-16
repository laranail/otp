<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Codes;

/**
 * Named character sets for stored codes. `laranail.otp.characters` takes a name or the characters themselves.
 */
enum Alphabet: string
{
    case Numeric = 'numeric';
    case Alphanumeric = 'alphanumeric';

    /**
     * Crockford's base32: no I, L, O or U, so a code read aloud or copied by hand is not mistaken.
     */
    case Crockford = 'crockford';

    /**
     * The characters for a setting that is either an alphabet name or a literal character set.
     */
    public static function resolve(string $setting): string
    {
        return self::tryFrom($setting)?->characters() ?? $setting;
    }

    public function characters(): string
    {
        return match ($this) {
            self::Numeric      => '0123456789',
            self::Alphanumeric => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
            self::Crockford    => '0123456789ABCDEFGHJKMNPQRSTVWXYZ',
        };
    }
}
