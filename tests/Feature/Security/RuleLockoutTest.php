<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Facades\Otp;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Rules\ValidOtp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Validator;
use Simtabi\Laranail\Otp\Algorithms\Totp;

/**
 * `ValidOtp::totp()` and `ValidOtp::recovery()` apply the verify lockout, as the delivered-code rule does.
 */
if (! class_exists(LockoutOwner::class)) {
    class LockoutOwner extends Model
    {
        protected $table = 'lockout_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    config(['laranail.otp.limits.verify_max' => 3, 'laranail.otp.limits.enabled' => true]);
    app('cache')->flush();
    Schema::create('lockout_owners', function (Blueprint $table): void {
        $table->id();
        $table->timestamps();
    });
});

function passesRule(ValidOtp $rule, string $code): bool
{
    return Validator::make(['code' => $code], ['code' => ['required', $rule]])->passes();
}

it('locks an authenticator code out after too many wrong ones', function (): void {
    $owner = LockoutOwner::create();
    $secret = Otp::totp()->enroll($owner);
    $totp = new Totp;
    $key = $secret->key()->bytes();
    expect(Otp::totp()->confirm($secret, $totp->at($key, time() - 30)))->toBeTrue();

    $right = $totp->at($key, time());
    $wrong = collect(['000000', '111111', '222222', '333333', '444444'])
        ->first(fn (string $c): bool => $totp->verify($key, $c) === null);

    foreach (range(1, 3) as $ignored) {
        expect(passesRule(ValidOtp::totp($owner), $wrong))->toBeFalse();
    }

    expect(passesRule(ValidOtp::totp($owner), $right))->toBeFalse();
});

it('locks recovery codes out after too many wrong ones', function (): void {
    $owner = LockoutOwner::create();
    $codes = Otp::recovery()->issue($owner);

    foreach (range(1, 3) as $ignored) {
        expect(passesRule(ValidOtp::recovery($owner), 'not-a-code'))->toBeFalse();
    }

    expect(passesRule(ValidOtp::recovery($owner), $codes[0]))->toBeFalse()
        ->and(Otp::recovery()->remaining($owner))->toBe(count($codes));
});

it('forgets the wrong guesses once a right code passes', function (): void {
    $owner = LockoutOwner::create();
    $codes = Otp::recovery()->issue($owner);

    foreach ([0, 1, 2] as $round) {
        expect(passesRule(ValidOtp::recovery($owner), 'not-a-code'))->toBeFalse()
            ->and(passesRule(ValidOtp::recovery($owner), 'not-a-code'))->toBeFalse()
            ->and(passesRule(ValidOtp::recovery($owner), $codes[$round]))->toBeTrue();
    }
});
