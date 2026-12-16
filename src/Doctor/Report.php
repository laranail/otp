<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Doctor;

/**
 * What the doctor found, and how many checks it made, so a clean report can be told from a doctor that checked nothing.
 */
final readonly class Report
{
    /**
     * @param list<Finding> $findings
     */
    public function __construct(public int $checks, public array $findings) {}

    public function failed(): bool
    {
        return array_any($this->findings, static fn (Finding $f): bool => $f->severity === Severity::Fail);
    }
}
