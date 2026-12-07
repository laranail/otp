<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use InvalidArgumentException;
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
            ->hasMigrations('create_otps_table', 'update_otps_table_add_attempts')
            ->runsMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(abstract: self::BINDING, concrete: function (): OtpService {
            return new OtpService(
                length: $this->positiveInteger(key: 'laranail.otp.length'),
                validity: $this->positiveInteger(key: 'laranail.otp.validity'),
                characters: config()->string(key: 'laranail.otp.characters'),
                maxAttempts: $this->positiveInteger(key: 'laranail.otp.max_attempts'),
                key: config()->string(key: 'app.key'),
            );
        });

        // The bare `otp` key is a flat container name any sibling package or the host
        // application could also claim. Kept as an alias so existing app('otp') callers
        // still resolve the same instance.
        $this->app->alias(abstract: self::BINDING, alias: self::DEPRECATED_BINDING);
    }

    /**
     * Read a setting that must be a whole number of at least 1.
     *
     * Values set in .env arrive as strings ("8"), and an application that published the config
     * before it cast them still passes strings, so both forms are accepted.
     */
    private function positiveInteger(string $key): int
    {
        $value = filter_var(
            value: config(key: $key),
            filter: FILTER_VALIDATE_INT,
            options: ['options' => ['min_range' => 1]],
        );

        if ($value === false) {
            throw new InvalidArgumentException(message: "Configuration value [{$key}] must be a positive integer.");
        }

        return $value;
    }
}
