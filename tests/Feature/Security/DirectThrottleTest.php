<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Facades\Otp;

/**
 * Calling the builders directly is throttled like the rules. A locked owner gets `false`, not an exception.
 */
if (! class_exists(DirectOwner::class)) {
    class DirectOwner extends Model
    {
        protected $table = 'direct_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    config(['laranail.otp.limits.verify_max' => 3, 'laranail.otp.limits.enabled' => true]);
    app('cache')->flush();
    Schema::create('direct_owners', function (Blueprint $table): void {
        $table->id();
        $table->timestamps();
    });
});

it('locks direct authenticator checks after too many wrong codes', function (): void {
    $owner = DirectOwner::create();
    $secret = Otp::totp()->enroll($owner);
    $totp = new Totp;
    $key = $secret->key()->bytes();
    expect(Otp::totp()->confirm($secret, $totp->at($key, time() - 30)))->toBeTrue();

    foreach (range(1, 3) as $ignored) {
        expect(Otp::totp()->verify($owner, 'wrong!'))->toBeFalse();
    }

    expect(Otp::totp()->verify($owner, $totp->at($key, time())))->toBeFalse();
});

it('locks direct recovery codes after too many wrong ones, without using a code up', function (): void {
    $owner = DirectOwner::create();
    $codes = Otp::recovery()->issue($owner);

    foreach (range(1, 3) as $ignored) {
        expect(Otp::recovery()->consume($owner, 'not-a-code'))->toBeFalse();
    }

    expect(Otp::recovery()->consume($owner, $codes[0]))->toBeFalse()
        ->and(Otp::recovery()->remaining($owner))->toBe(count($codes));
});

it('forgets the wrong guesses once a direct check succeeds', function (): void {
    $owner = DirectOwner::create();
    $codes = Otp::recovery()->issue($owner);

    foreach ([0, 1, 2] as $round) {
        expect(Otp::recovery()->consume($owner, 'not-a-code'))->toBeFalse()
            ->and(Otp::recovery()->consume($owner, 'not-a-code'))->toBeFalse()
            ->and(Otp::recovery()->consume($owner, $codes[$round]))->toBeTrue();
    }
});

it('stays open when the verify limit is turned off', function (): void {
    config(['laranail.otp.limits.verify_max' => 0]);
    $owner = DirectOwner::create();
    $codes = Otp::recovery()->issue($owner);

    foreach (range(1, 20) as $ignored) {
        Otp::recovery()->consume($owner, 'not-a-code');
    }

    expect(Otp::recovery()->consume($owner, $codes[0]))->toBeTrue();
});
