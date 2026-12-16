<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Recovery\RecoveryCodes;

/**
 * Issues and uses recovery codes for a user model.
 */
final readonly class RecoveryBuilder
{
    public function __construct(private RecoveryCodes $codes, private ?int $count = null) {}

    public function count(int $count): self
    {
        if ($count < 1) {
            throw new InvalidArgumentException(message: 'At least one recovery code must be issued.');
        }

        return new self($this->codes, $count);
    }

    /**
     * @return list<string>
     */
    public function issue(Model $owner): array
    {
        return $this->codes->issue($owner, $this->count);
    }

    public function consume(Model $owner, #[SensitiveParameter] string $input): bool
    {
        return $this->codes->consume($owner, $input);
    }

    public function remaining(Model $owner): int
    {
        return $this->codes->remaining($owner);
    }

    /**
     * @return list<string>
     */
    public function reveal(Model $owner): array
    {
        return $this->codes->reveal($owner);
    }
}
