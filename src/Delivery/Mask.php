<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

/**
 * A destination reduced to a hint a person recognises and a log can keep.
 */
final class Mask
{
    public static function destination(string $destination): string
    {
        if (str_contains($destination, '@')) {
            [$local, $domain] = explode('@', $destination, 2);

            return $local === '' ? '***' : $local[0] . '***@' . $domain;
        }

        return mb_strlen($destination) > 4 ? '***' . mb_substr($destination, -4) : '***';
    }
}
