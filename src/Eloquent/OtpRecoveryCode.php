<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Hidden;

/**
 * One recovery code of an owner: a keyed hash to find it by, and, under the reversible strategy,
 * an encrypted copy so the owner can be shown the codes still unused.
 *
 * @property \Illuminate\Support\Carbon|null $used_at
 */
#[Hidden(['code', 'code_hash'])]
class OtpRecoveryCode extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config()->string(key: 'laranail.otp.recovery.table', default: 'otp_recovery_codes');
    }

    protected function casts(): array
    {
        return [
            'code'    => 'encrypted',
            'used_at' => 'immutable_datetime',
        ];
    }
}
