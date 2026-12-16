<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Services;

use SensitiveParameter;
use Simtabi\Laranail\Otp\Codes\Settings;
use Simtabi\Laranail\Otp\Codes\CodeStore;

/**
 * Stored one-time codes with settings fixed at construction.
 *
 * @deprecated since 0.2.0, use {@see CodeStore}, which reads its settings on every call. This
 *             class keeps its five-argument constructor and every method; removal not before 1.0.
 */
class OtpService extends CodeStore
{
    /**
     * @param int $maxAttempts wrong codes an identifier may submit before its active code is deleted
     * @param string $key the application key; codes are stored as an HMAC keyed with it
     */
    public function __construct(
        int $length,
        int $validity,
        string $characters,
        int $maxAttempts = 5,
        #[SensitiveParameter]
        string $key = '',
    ) {
        $settings = new Settings(length: $length, validity: $validity, characters: $characters, maxAttempts: $maxAttempts, key: $key);

        parent::__construct(settings: static fn (): Settings => $settings);
    }
}
