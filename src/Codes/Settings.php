<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Codes;

use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Contracts\Config\Repository;

/**
 * The settings one code operation runs with.
 *
 * Built per call, never held by the store, so a changed setting applies to the next call.
 */
final readonly class Settings
{
    public function __construct(
        public int $length,
        public int $validity,
        public string $characters,
        public int $maxAttempts,
        #[SensitiveParameter]
        public string $key,
    ) {
        if ($this->characters === '') {
            throw new InvalidArgumentException(message: 'Configuration value [laranail.otp.characters] must not be empty.');
        }
    }

    public static function fromConfig(Repository $config): self
    {
        return new self(
            length: self::positiveInteger(config: $config, key: 'laranail.otp.length'),
            validity: self::positiveInteger(config: $config, key: 'laranail.otp.validity'),
            characters: Alphabet::resolve($config->string(key: 'laranail.otp.characters')),
            maxAttempts: self::positiveInteger(config: $config, key: 'laranail.otp.max_attempts'),
            key: $config->string(key: 'app.key'),
        );
    }

    /**
     * Read a setting that must be a whole number of at least 1.
     *
     * Values set in .env arrive as strings ("8"), and an application that published the config
     * before it cast them still passes strings, so both forms are accepted.
     */
    private static function positiveInteger(Repository $config, string $key): int
    {
        $value = filter_var(
            value: $config->get(key: $key),
            filter: FILTER_VALIDATE_INT,
            options: ['options' => ['min_range' => 1]],
        );

        if ($value === false) {
            throw new InvalidArgumentException(message: "Configuration value [{$key}] must be a positive integer.");
        }

        return $value;
    }
}
