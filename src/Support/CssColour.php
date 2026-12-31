<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Support;

/**
 * Whether a value is a CSS colour that is safe to write into a style attribute.
 */
final class CssColour
{
    private const array FUNCTIONS = ['rgb', 'rgba', 'hsl', 'hsla', 'hwb', 'lab', 'lch', 'oklab', 'oklch', 'color', 'color-mix', 'light-dark', 'var', 'calc', 'min', 'max', 'clamp'];

    public static function accepts(string $value): bool
    {
        if (preg_match('/^[#a-zA-Z0-9(),.%\s\/-]+$/', $value) !== 1) {
            return false;
        }

        // Only colour and arithmetic functions: `url()` and its relatives fetch an address.
        preg_match_all('/([a-zA-Z0-9-]+)\(/', $value, $calls);

        return array_diff(array_map(strtolower(...), $calls[1]), self::FUNCTIONS) === [];
    }
}
