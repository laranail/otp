<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Codes;

use Illuminate\Contracts\Config\Repository;
use Simtabi\Laranail\Otp\Services\OtpService;

/**
 * The store the container binds: settings are read from `laranail.otp.*` on every call.
 *
 * It extends `OtpService` so that code type-hinting the 0.1.x class keeps receiving it. The first
 * read happens at construction, so an invalid setting still fails when the service is resolved.
 */
final class ConfiguredCodeStore extends OtpService
{
    public function __construct(Repository $config)
    {
        Settings::fromConfig(config: $config);

        CodeStore::__construct(settings: static fn (): Settings => Settings::fromConfig(config: $config));
    }
}
