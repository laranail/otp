<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Commands;

use Simtabi\Laranail\Otp\Cleanup\Cleaner;
use Simtabi\Laranail\Package\Tools\Commands\Command;
use Simtabi\Laranail\Package\Tools\Commands\Concerns\SupportsNamespacedNames;

final class PruneCommand extends Command
{
    use SupportsNamespacedNames;

    protected $signature = 'laranail::otp.prune
                            {--preview : Count what would be removed and remove nothing}';

    protected $description = 'Remove expired codes and links, spent recovery codes and abandoned authenticator enrolments';

    public function handle(Cleaner $cleaner): int
    {
        $preview = (bool) $this->option('preview');
        $report = $preview ? $cleaner->preview() : $cleaner->prune();
        $verb = $preview ? 'Would remove' : 'Removed';

        $this->components->twoColumnDetail("{$verb} expired codes and links", (string) $report->otps);
        $this->components->twoColumnDetail("{$verb} spent recovery codes", (string) $report->recoveryCodes);
        $this->components->twoColumnDetail("{$verb} abandoned enrolments", (string) $report->secrets);

        return self::SUCCESS;
    }
}
