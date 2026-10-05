<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use Simtabi\Laranail\Package\Tools\Package;
use Simtabi\Laranail\Otp\Services\OtpService;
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
            ->hasMigration(migrationFileName: 'create_otps_table')
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(abstract: self::BINDING, concrete: function (): OtpService {
            return new OtpService(
                length: config()->integer(key: 'laranail.otp.length'),
                validity: config()->integer(key: 'laranail.otp.validity'),
                characters: config()->string(key: 'laranail.otp.characters'),
            );
        });

        // The bare `otp` key is a flat container name any sibling package or the host
        // application could also claim. Kept as an alias so existing app('otp') callers
        // still resolve the same instance.
        $this->app->alias(abstract: self::BINDING, alias: self::DEPRECATED_BINDING);
    }
}
