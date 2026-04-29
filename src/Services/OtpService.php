<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Services;

use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Models\Otp;

final class OtpService
{
    public function __construct(
        private int $length,
        private int $validity,
        private string $characters
    ) {
    }

    public function generate(string $identifier): Otp
    {
        return Otp::create(attributes: [
            'identifier' => $identifier,
            'token'      => $this->createRandomToken(),
            'expires_at' => Carbon::now()->addMinutes(value: $this->validity),
        ]);
    }

    public function validate(string $identifier, string $token): bool
    {
        $model = Otp::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->get(columns: ['id', 'token'])
            ->first(callback: fn (Otp $otp): bool => hash_equals(known_string: $otp->token, user_string: $token));

        return (bool) tap(
            value: $model?->exists() === true,
            callback: fn (): ?bool => $model?->delete()
        );
    }

    public function getOtpValidationRules(): array
    {
        return [
            'required',
            'string',
            'min:' . $this->length,
            'max:' . $this->length,
        ];
    }

    private function createRandomToken(): string
    {
        $randomString = '';
        $charactersLength = mb_strlen(string: $this->characters);

        for ($i = 0; $i < $this->length; $i++) {
            $randomString .= $this->characters[random_int(min: 0, max: $charactersLength - 1)];
        }

        return $randomString;
    }
}
