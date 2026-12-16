<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Simtabi\Laranail\Otp\Providers\OtpServiceProvider;

abstract class TestCase extends BaseTestCase
{
    /**
     * SQLite in memory unless `DB_CONNECTION` names `mysql` or `pgsql`, which read the usual `DB_*` variables.
     * A real server keeps its tables between tests, so those runs are serial and wipe first; see
     * `defineDatabaseMigrations()` and `docs/installation.md`.
     *
     * @return array<string, mixed>
     */
    protected static function connection(): array
    {
        $driver = (string) (getenv('DB_CONNECTION') ?: 'sqlite');

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver'   => $driver,
            'host'     => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
            'port'     => (string) (getenv('DB_PORT') ?: ''),
            'database' => (string) getenv('DB_DATABASE'),
            'username' => (string) getenv('DB_USERNAME'),
            'password' => (string) getenv('DB_PASSWORD'),
            'charset'  => $driver === 'mysql' ? 'utf8mb4' : 'utf8',
            'prefix'   => '',
        ];
    }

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
        $app['config']->set('database.connections.testing', static::connection());
        $app['config']->set('laranail.otp.length', 6);
        $app['config']->set('laranail.otp.validity', 10);
        $app['config']->set('laranail.otp.characters', '0123456789');
        $app['config']->set('laranail.otp.max_attempts', 5);
    }

    protected function defineDatabaseMigrations(): void
    {
        if (config('database.connections.testing.driver') !== 'sqlite') {
            $this->artisan('db:wipe')->run();
        }

        $this->loadMigrationsFrom(paths: dirname(path: __DIR__) . '/database/migrations');
    }
}
