<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Simtabi\Laranail\Otp\Providers\OtpServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            OtpServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        // Generated per run: a fixed placeholder key reads as a leaked secret to scanners.
        $app['config']->set('app.key', 'base64:' . base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'                  => 'sqlite',
            'database'                => ':memory:',
            'prefix'                  => '',
            'foreign_key_constraints' => true,
        ]);
        $app['config']->set('laranail.otp.length', 6);
        $app['config']->set('laranail.otp.validity', 10);
        $app['config']->set('laranail.otp.characters', '0123456789');
        $app['config']->set('laranail.otp.max_attempts', 5);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(paths: dirname(path: __DIR__) . '/database/migrations');
    }
}
