<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Simtabi\Laranail\Otp\Database\Factories\OtpFactory;

/**
 * @property string $identifier
 * @property string $token
 * @property int $attempts
 * @property \Carbon\CarbonImmutable $expires_at
 */
#[Hidden(['token'])]
class Otp extends Model
{
    /** @use HasFactory<OtpFactory> */
    use HasFactory;

    use Prunable;

    protected $guarded = [];

    public static function newFactory(): OtpFactory
    {
        return new OtpFactory;
    }

    /**
     * The configured table. An application that already keeps one-time codes in a table of its own
     * can name it here instead of migrating the rows. Eloquent builds models with `new`, so there is
     * no constructor for the configuration repository to be injected into.
     */
    public function getTable(): string
    {
        // @facade-call-exempt: Eloquent constructs models directly; resolved per call, never retained.
        return config()->string(key: 'laranail.otp.table', default: 'otps');
    }

    /**
     * The configured connection. One set explicitly on the instance still wins, so Eloquent's own
     * hydration path, which calls setConnection() on every model it builds, is unaffected.
     */
    public function getConnectionName(): ?string
    {
        // @facade-call-exempt: Eloquent constructs models directly; resolved per call, never retained.
        return $this->connection ?? config(key: 'laranail.otp.connection');
    }

    /**
     * @param Builder<self> $builder
     *
     * @return Builder<self>
     */
    public function scopeActive(Builder $builder): Builder
    {
        return $builder->where(column: 'expires_at', operator: '>=', value: now());
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where(column: 'expires_at', operator: '<', value: now());
    }

    public function invalidate(): void
    {
        $this->delete();
    }

    protected function casts(): array
    {
        return [
            'attempts'   => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
