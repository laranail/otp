<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Eloquent;

use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For a model that owns authenticators. Enrolment and checking live in `Secrets\SecretManager`.
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasOtp
{
    /**
     * @return MorphMany<OtpRecoveryCode, $this>
     */
    public function otpRecoveryCodes(): MorphMany
    {
        return $this->morphMany(OtpRecoveryCode::class, 'owner');
    }

    /**
     * @return MorphMany<OtpSecret, $this>
     */
    public function otpSecrets(): MorphMany
    {
        return $this->morphMany(OtpSecret::class, 'owner');
    }
}
