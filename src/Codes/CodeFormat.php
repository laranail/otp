<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Codes;

use InvalidArgumentException;

/**
 * How a code is shown to a person: `123456` as `123-456`. Display only; `CodeStore::validate()` reads the grouped form back.
 */
final readonly class CodeFormat
{
    public function __construct(public int $groupSize = 3, public string $separator = '-')
    {
        if ($this->groupSize < 1) {
            throw new InvalidArgumentException(message: 'A group has at least one character.');
        }

        if ($this->separator === '') {
            throw new InvalidArgumentException(message: 'The separator must not be empty.');
        }
    }

    public function format(string $code): string
    {
        return implode($this->separator, mb_str_split($code, $this->groupSize));
    }
}
