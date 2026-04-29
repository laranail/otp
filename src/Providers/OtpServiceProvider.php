<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use Illuminate\Support\ServiceProvider;
use Simtabi\Laranail\Otp\Services\OtpService;

class OtpServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            path: __DIR__ . '/../../config/otp.php',
            key: 'otp'
        );

        $this->app->singleton(abstract: 'otp', concrete: function (): OtpService {
            return new OtpService(
                length: config()->integer(key: 'otp.length'),
                validity: config()->integer(key: 'otp.validity'),
                characters: config()->string(key: 'otp.characters')
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(paths: __DIR__ . '/../../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes(paths: [
                __DIR__ . '/../../config/otp.php' => config_path(path: 'otp.php'),
            ], groups: 'otp-config');

            $this->publishesMigrations(paths: [
                __DIR__ . '/../../database/migrations' => database_path(path: 'migrations'),
            ]);
        }
    }
}
