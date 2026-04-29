<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Database\Factories;

use Illuminate\Support\Str;
use Simtabi\Laranail\Otp\Models\Otp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Simtabi\Laranail\Otp\Models\Otp>
 */
class OtpFactory extends Factory
{
    protected $model = Otp::class;

    public function definition(): array
    {
        return [
            'identifier' => fake()->unique()->safeEmail(),
            'token'      => Str::random(length: 6),
            'expires_at' => now()->addMinutes(value: 10),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
