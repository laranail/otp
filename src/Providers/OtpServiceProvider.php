<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use Simtabi\Laranail\Otp\Codes\CodeStore;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Package\Tools\Package;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Secrets\SecretManager;
use Illuminate\Contracts\Foundation\Application;
use Simtabi\Laranail\Otp\Recovery\RecoveryCodes;
use Simtabi\Laranail\Otp\Replay\CacheReplayGuard;
use Simtabi\Laranail\Otp\Codes\ConfiguredCodeStore;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Simtabi\Laranail\Package\Tools\Providers\PackageServiceProvider;

class OtpServiceProvider extends PackageServiceProvider
{
    /**
     * The container key the OtpService is bound under.
     */
    public const string BINDING = 'laranail.otp';

    /**
     * The bare key this package used to bind under, kept as a container alias of {@see BINDING}.
     *
     * @deprecated Resolve `laranail.otp` (or the Otp facade) instead. The `otp` alias
     *             may be removed in the next minor after 0.1.
     */
    public const string DEPRECATED_BINDING = 'otp';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(name: 'laranail/otp')
            ->hasConfigFile(configFileName: 'otp')
            ->hasMigrations('create_otps_table', 'update_otps_table_add_attempts');

        // Read before the package config is merged, so only an application's own setting can turn it off.
        if (filter_var(config(key: 'laranail.otp.secrets.migrate', default: true), FILTER_VALIDATE_BOOLEAN)) {
            $package->hasMigration('create_otp_secrets_table');
        }

        if (filter_var(config(key: 'laranail.otp.recovery.migrate', default: true), FILTER_VALIDATE_BOOLEAN)) {
            $package->hasMigration('create_otp_recovery_codes_table');
        }

        $package->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(abstract: self::BINDING, concrete: static fn (Application $app): CodeStore => new ConfiguredCodeStore(config: $app->make(Repository::class)));

        $this->app->bind(abstract: ReplayGuard::class, concrete: static fn (Application $app): ReplayGuard => new CacheReplayGuard(cache: $app->make(CacheRepository::class)));

        $this->app->bind(abstract: SecretManager::class, concrete: static fn (Application $app): SecretManager => new SecretManager(guard: $app->make(ReplayGuard::class)));

        $this->app->bind(abstract: RecoveryCodes::class, concrete: static fn (Application $app): RecoveryCodes => new RecoveryCodes(config: $app->make(Repository::class), events: $app->make(Dispatcher::class)));

        // The bare `otp` key is a flat container name any sibling package or the host
        // application could also claim. Kept as an alias so existing app('otp') callers
        // still resolve the same instance.
        $this->app->alias(abstract: self::BINDING, alias: self::DEPRECATED_BINDING);
    }
}
