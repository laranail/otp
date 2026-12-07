<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;
use Simtabi\Laranail\Package\Tools\Testing\TestCredentials;

describe(description: 'Otp', tests: function () {
    it(description: 'can generate an otp and save it to the database', closure: function () {
        $identifier = 'example@example.com';

        $otp = Otp::generate(identifier: $identifier);
        $dbOtp = OtpModel::query()->firstWhere(column: 'identifier', operator: '=', value: $identifier);

        // The database keeps a keyed hash; only the returned model carries the plain code.
        expect(value: $dbOtp)->not->toBeNull()
            ->and(value: $dbOtp->token)->not->toBe(expected: $otp->token)
            ->and(value: $dbOtp->identifier)->toBe(expected: $identifier)
            ->and(value: $otp->token)->toHaveLength(number: config(key: 'laranail.otp.length'));
    });

    it(description: 'can generate an otp of a configured length', closure: function () {
        config(key: ['laranail.otp.length' => 10]);

        $otp = app(abstract: 'otp')->generate(identifier: fake()->safeEmail());

        expect(value: $otp->token)->toHaveLength(number: 10);
    });

    it(description: 'can validate an active token', closure: function () {
        $identifier = fake()->safeEmail();

        $otp = Otp::generate(identifier: $identifier);

        $validated = Otp::validate(identifier: $identifier, token: $otp->token);

        expect(value: $validated)->toBeTrue();
    });

    it(description: 'invalidates a token upon first use', closure: function () {
        $otp = Otp::generate(identifier: fake()->safeEmail());

        expect(value: Otp::validate(identifier: $otp->identifier, token: $otp->token))->toBeTrue()
            ->and(value: $otp->fresh())->toBeNull();
    });

    it(description: 'cannot validate with an invalid token', closure: function () {
        $identifier = fake()->safeEmail();

        $otp = Otp::generate(identifier: $identifier);
        $wrongToken = TestCredentials::secret('wrong', 3);

        expect(value: $wrongToken)->not->toBe(expected: $otp->token);

        $validated = Otp::validate(identifier: $identifier, token: $wrongToken);

        expect(value: $validated)->toBeFalse();
    });

    it(description: 'cannot validate an expired token', closure: function () {
        $this->freezeTime();

        $identifier = fake()->safeEmail();
        $otp = Otp::generate(identifier: $identifier);

        $this->travelTo(date: now()->addMinutes(value: config(key: 'laranail.otp.validity') + 1));

        $validated = Otp::validate(identifier: $identifier, token: $otp->token);

        expect(value: $validated)->toBeFalse();
    });

    it(description: 'cannot validate a token that does not exist', closure: function () {
        $validated = Otp::validate(identifier: fake()->safeEmail(), token: (string) random_int(min: 1000, max: 9999));

        expect(value: $validated)->toBeFalse();
    });

    it(description: 'returns otp validation rules from the configured length', closure: function () {
        $rules = Otp::getOtpValidationRules();

        expect(value: $rules)->toBe(['required', 'string', 'min:' . config(key: 'laranail.otp.length'), 'max:' . config(key: 'laranail.otp.length')]);
    });

    it(description: 'never stores the plain code in the database', closure: function () {
        $otp = Otp::generate(identifier: fake()->safeEmail());

        $record = DB::table(table: 'otps')->first();

        expect(value: $record->token)->not->toBe(expected: $otp->token)
            ->and(value: mb_strlen(string: $record->token))->toBe(expected: 64);
    });

    it(description: 'can prune expired otps', closure: function () {
        $expiredOtp = OtpModel::factory()->expired()->create();
        $validOtp = OtpModel::factory()->create();

        expect(value: OtpModel::count())->toBe(expected: 2);

        $this->artisan(command: 'model:prune', parameters: ['--model' => OtpModel::class]);

        expect(value: OtpModel::count())->toBe(expected: 1)
            ->and(value: $expiredOtp->fresh()?->exists())->toBeNull()
            ->and(value: $validOtp->fresh()?->exists())->toBeTrue();
    });

    it(description: 'can scope active otps', closure: function () {
        $expiredOtp = OtpModel::factory()->expired()->create();
        $validOtp = OtpModel::factory()->create();

        $activeOtps = OtpModel::query()->active()->get();

        expect(value: $activeOtps->contains(key: $expiredOtp))->toBeFalse()
            ->and(value: $activeOtps->contains(key: $validOtp))->toBeTrue();
    });

    it(description: 'can invalidate a token directly on the model', closure: function () {
        $otp = OtpModel::factory()->create();

        $otp->invalidate();

        expect(value: $otp->fresh())->toBeNull();
    });
});
