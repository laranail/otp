<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use Simtabi\Laranail\PackageTools\Package;
use Simtabi\Laranail\Otp\Services\OtpService;
use Simtabi\Laranail\PackageTools\Providers\PackageServiceProvider;

class OtpServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name(name: 'simtabi/laranail-otp')
            ->hasConfigFile(configFileName: 'otp')
            ->hasMigration(migrationFileName: 'create_otps_table')
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(abstract: 'otp', concrete: function (): OtpService {
            return new OtpService(
                length: config()->integer(key: 'otp.length'),
                validity: config()->integer(key: 'otp.validity'),
                characters: config()->string(key: 'otp.characters')
            );
        });
    }
}
