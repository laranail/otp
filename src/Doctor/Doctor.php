<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Doctor;

use Simtabi\Laranail\Otp\Models\Otp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\DatabaseManager;
use Simtabi\Laranail\Otp\Cleanup\Cleaner;
use Illuminate\Contracts\Config\Repository;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Eloquent\OtpRecoveryCode;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;

/**
 * Looks for the setup mistakes that fail late and quietly. It reads configuration and the local
 * database and nothing else: no network, no mail sent, no code issued.
 */
final readonly class Doctor
{
    public function __construct(
        private Repository $config,
        private DatabaseManager $db,
        private ChannelRegistry $channels,
        private ModeResolver $mode,
        private Cleaner $cleaner,
    ) {}

    public function run(): Report
    {
        $checks = [
            $this->appKey(...),
            $this->tables(...),
            $this->mode(...),
            $this->cache(...),
            $this->channels(...),
            $this->prune(...),
            $this->settings(...),
            $this->limits(...),
        ];

        $findings = [];

        foreach ($checks as $check) {
            $finding = $check();

            if ($finding !== null) {
                $findings[] = $finding;
            }
        }

        return new Report(count($checks), $findings);
    }

    private function appKey(): ?Finding
    {
        $key = $this->config->get('app.key');

        return is_string($key) && $key !== ''
            ? null
            : new Finding('app-key', Severity::Fail, 'app.key is not set. Authenticator secrets are encrypted with it, so they cannot be stored or read. Run php artisan key:generate.');
    }

    private function tables(): ?Finding
    {
        $models = [new Otp];

        if ($this->config->get('laranail.otp.secrets.migrate', true)) {
            $models[] = new OtpSecret;
        }

        if ($this->config->get('laranail.otp.recovery.migrate', true)) {
            $models[] = new OtpRecoveryCode;
        }

        $missing = array_map(
            static fn (Model $m): string => $m->getTable(),
            array_filter($models, fn (Model $m): bool => ! $this->db->connection($m->getConnectionName())->getSchemaBuilder()->hasTable($m->getTable())),
        );

        return $missing === []
            ? null
            : new Finding('tables', Severity::Fail, 'Missing table(s): ' . implode(', ', $missing) . '. Run php artisan migrate.');
    }

    private function mode(): ?Finding
    {
        $problem = $this->mode->problem();

        return $problem === null ? null : new Finding('mode', Severity::Warn, $problem);
    }

    private function cache(): ?Finding
    {
        $store = (string) $this->config->get('cache.default');
        $driver = $this->config->get("cache.stores.{$store}.driver");

        return in_array($driver, ['array', 'null'], true)
            ? new Finding('cache', Severity::Warn, "The default cache store [{$store}] uses the [{$driver}] driver, which forgets everything between requests. Rate limits, lockouts and replay protection need a shared store.")
            : null;
    }

    private function channels(): ?Finding
    {
        if (filter_var($this->config->get('laranail.otp.delivery.log', false), FILTER_VALIDATE_BOOLEAN)) {
            return new Finding('log-channel', Severity::Warn, 'The log delivery channel is on, so codes are written to the log where anyone who can read it can use them. Turn OTP_DELIVERY_LOG off outside local development.');
        }

        return $this->channels->names() === []
            ? new Finding('channels', Severity::Warn, 'No delivery channel is registered, so a code cannot be sent. Install illuminate/notifications for mail, or register a channel.')
            : null;
    }

    private function prune(): ?Finding
    {
        if (filter_var($this->config->get('laranail.otp.cleanup.schedule', false), FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $waiting = $this->cleaner->preview()->total();

        return $waiting > 0
            ? new Finding('prune', Severity::Warn, "{$waiting} row(s) are ready to be pruned and nothing is scheduled to remove them. Set OTP_CLEANUP_SCHEDULE=true or run php artisan laranail::otp.prune.")
            : null;
    }

    private function settings(): ?Finding
    {
        $problems = [];

        if ((int) $this->config->get('laranail.otp.length', 6) < 6) {
            $problems[] = 'codes shorter than 6 characters are easy to guess';
        }

        if ((int) $this->config->get('laranail.otp.max_attempts', 5) < 1) {
            $problems[] = 'max_attempts below 1 allows unlimited guesses at one code';
        }

        return $problems === [] ? null : new Finding('settings', Severity::Warn, ucfirst(implode('; ', $problems)) . '.');
    }

    private function limits(): ?Finding
    {
        return filter_var($this->config->get('laranail.otp.limits.enabled', true), FILTER_VALIDATE_BOOLEAN)
            ? null
            : new Finding('limits', Severity::Warn, 'Limits are switched off: sending and verifying are not rate limited.');
    }
}
