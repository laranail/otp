<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Cleanup;

use InvalidArgumentException;
use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Models\Otp;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Config\Repository;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Eloquent\OtpRecoveryCode;

/**
 * Removes what is no longer of use, after a grace period set in `laranail.otp.cleanup.*`:
 * delivered codes and magic-link rows expired past the grace, recovery codes used longer ago than
 * the retention, and enrolments never confirmed within the window. Live data is never touched.
 *
 * `preview()` counts what `prune()` would remove, and deletes nothing. A table an application
 * chose not to migrate is skipped.
 */
final readonly class Cleaner
{
    public function __construct(private Repository $config) {}

    public function preview(): CleanupReport
    {
        return new CleanupReport(
            otps: $this->count($this->expiredCodes()),
            recoveryCodes: $this->count($this->spentRecoveryCodes()),
            secrets: $this->count($this->abandonedSecrets()),
        );
    }

    public function prune(): CleanupReport
    {
        return new CleanupReport(
            otps: $this->remove($this->expiredCodes()),
            recoveryCodes: $this->remove($this->spentRecoveryCodes()),
            secrets: $this->remove($this->abandonedSecrets()),
        );
    }

    /**
     * @return Builder<Otp>
     */
    private function expiredCodes(): Builder
    {
        return Otp::query()->where('expires_at', '<', Carbon::now()->subMinutes($this->setting('grace_minutes', 60)));
    }

    /**
     * A code never used has a null `used_at`, which no comparison matches, so it is never selected.
     *
     * @return Builder<OtpRecoveryCode>
     */
    private function spentRecoveryCodes(): Builder
    {
        return OtpRecoveryCode::query()->where('used_at', '<', Carbon::now()->subDays($this->setting('recovery_days', 30)));
    }

    /**
     * @return Builder<OtpSecret>
     */
    private function abandonedSecrets(): Builder
    {
        return OtpSecret::query()->whereNull('confirmed_at')->where('created_at', '<', Carbon::now()->subHours($this->setting('unconfirmed_hours', 24)));
    }

    /**
     * @param Builder<covariant \Illuminate\Database\Eloquent\Model> $query
     */
    private function count(Builder $query): int
    {
        return $this->exists($query) ? $query->count() : 0;
    }

    /**
     * @param Builder<covariant \Illuminate\Database\Eloquent\Model> $query
     */
    private function remove(Builder $query): int
    {
        return $this->exists($query) ? $query->delete() : 0;
    }

    /**
     * @param Builder<covariant \Illuminate\Database\Eloquent\Model> $query
     */
    private function exists(Builder $query): bool
    {
        $model = $query->getModel();

        return Schema::connection($model->getConnectionName())->hasTable($model->getTable());
    }

    private function setting(string $name, int $default): int
    {
        $value = $this->config->integer('laranail.otp.cleanup.' . $name, $default);

        if ($value < 0) {
            throw new InvalidArgumentException(message: "Configuration value [laranail.otp.cleanup.{$name}] must not be negative, [{$value}] given.");
        }

        return $value;
    }
}
