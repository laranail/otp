<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Contracts;

use Stringable;
use Illuminate\Contracts\Auth\Authenticatable;
use Simtabi\Laranail\Otp\Builders\CodeBuilder;
use Simtabi\Laranail\Otp\Builders\LinkBuilder;
use Simtabi\Laranail\Otp\Builders\TotpBuilder;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApps;
use Simtabi\Laranail\Otp\Builders\VerifyBuilder;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;
use Simtabi\Laranail\Otp\Builders\RecoveryBuilder;

/**
 * The one entry point: delivered codes, authenticator apps, magic links and recovery codes.
 *
 * A subject is a user instance (an Eloquent model or any `Authenticatable`), or a string for
 * anything else, such as an email address being verified.
 */
interface Otp
{
    public function code(): CodeBuilder;

    public function verify(Authenticatable|Stringable|string $subject, string $purpose = 'default'): VerifyBuilder;

    public function link(): LinkBuilder;

    public function recovery(): RecoveryBuilder;

    public function totp(): TotpBuilder;

    /**
     * The authenticator apps secrets can be enrolled for; register your own here.
     */
    public function apps(): AuthenticatorApps;

    /**
     * The 0.1.x call, kept so the facade and code type-hinting the old class keep working.
     */
    public function generate(string $identifier): OtpModel;

    public function validate(string $identifier, string $token): bool;

    public function forget(string $identifier): void;

    /**
     * @return array<int, string>
     */
    public function getOtpValidationRules(): array;
}
