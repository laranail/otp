<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Commands;

use Simtabi\Laranail\Otp\Doctor\Doctor;
use Simtabi\Laranail\Otp\Doctor\Severity;
use Simtabi\Laranail\Package\Tools\Commands\Command;
use Simtabi\Laranail\Package\Tools\Commands\Concerns\SupportsNamespacedNames;

final class DoctorCommand extends Command
{
    use SupportsNamespacedNames;

    protected $signature = 'laranail::otp.doctor
                            {--strict : Exit non-zero for a warning as well as a failure}';

    protected $description = 'Check the OTP setup for mistakes that fail late: key, tables, cache, channels, pruning and settings';

    public function handle(Doctor $doctor): int
    {
        $report = $doctor->run();

        foreach ($report->findings as $finding) {
            $this->components->{$finding->severity === Severity::Fail ? 'error' : 'warn'}("{$finding->check}: {$finding->message}");
        }

        $problems = count($report->findings);
        $this->components->info("{$report->checks} checks, {$problems} " . ($problems === 1 ? 'problem' : 'problems') . '.');

        return $report->failed() || ($this->option('strict') && $problems > 0) ? self::FAILURE : self::SUCCESS;
    }
}
