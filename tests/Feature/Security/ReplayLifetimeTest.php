<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Verification\TotpVerifier;

/**
 * A claimed step must be remembered for as long as its code can still be accepted, which grows with
 * the period and the window (RFC 6238 section 5.2).
 */
beforeEach(fn () => Carbon::setTestNow(Carbon::createFromTimestamp(6_000_000)));

afterEach(fn () => Carbon::setTestNow());

it('refuses a used code for as long as the code is still in the window', function (int $period, int $window): void {
    $totp = new Totp(period: $period);
    $key = Secret::generate()->bytes();
    $verifier = new TotpVerifier($totp, app(ReplayGuard::class));
    $start = Carbon::now()->getTimestamp();

    // The earliest moment the code is accepted: a whole window before its own step.
    $code = $totp->at($key, $start + $window * $period);
    expect($verifier->verify('user:1', $key, $code, window: $window))->toBeTrue();

    // The last second it is still accepted.
    Carbon::setTestNow(Carbon::createFromTimestamp($start + (2 * $window + 1) * $period - 1));
    expect($totp->verify($key, $code, window: $window))->not->toBeNull()
        ->and($verifier->verify('user:1', $key, $code, window: $window))->toBeFalse();
})->with([
    'a one-minute period'  => [60, 1],
    'the widest window'    => [30, 5],
]);
