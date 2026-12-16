<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One authenticator an owner has enrolled. The secret is encrypted with the application key, so a
 * database dump alone cannot produce codes; `previous_keys` rotation applies as for any encrypted cast.
 *
 * @property int $id
 * @property string $owner_type
 * @property string $owner_id
 * @property SecretType $type
 * @property Algorithm $algorithm
 * @property int $digits
 * @property int $period
 * @property int $counter
 * @property \Illuminate\Support\Carbon|null $confirmed_at
 */
#[Hidden(['secret'])]
class OtpSecret extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config()->string(key: 'laranail.otp.secrets.table', default: 'otp_secrets');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function key(): Secret
    {
        return Secret::fromBase32((string) $this->getAttribute('secret'));
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    protected function casts(): array
    {
        return [
            'secret'       => 'encrypted',
            'type'         => SecretType::class,
            'algorithm'    => Algorithm::class,
            'digits'       => 'integer',
            'period'       => 'integer',
            'counter'      => 'integer',
            'confirmed_at' => 'immutable_datetime',
        ];
    }
}
