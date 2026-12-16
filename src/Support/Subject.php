<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Support;

use Stringable;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Turns whatever identifies the person into one stable string, so a user instance can be
 * passed straight in: a model is `morphClass:key`, another `Authenticatable` is `class:authIdentifier`.
 */
final class Subject
{
    public static function key(Authenticatable|Stringable|string $subject): string
    {
        $key = match (true) {
            $subject instanceof Model           => $subject->getMorphClass() . ':' . $subject->getKey(),
            $subject instanceof Authenticatable => $subject::class . ':' . $subject->getAuthIdentifier(),
            default                             => (string) $subject,
        };

        if ($key === '' || str_ends_with($key, ':')) {
            throw new InvalidArgumentException(message: 'A subject must not be empty, and a model must be saved before it can be one.');
        }

        return $key;
    }
}
