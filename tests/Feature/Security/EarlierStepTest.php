<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Verification\TotpVerifier;

/**
 * Once a code has been used, the unused code of an earlier step is stale too (RFC 6238 section 5.2).
 */
afterEach(fn () => Carbon::setTestNow());

it('refuses an earlier step after a later one was used', function (): void {
    Carbon::setTestNow(Carbon::createFromTimestamp(6_000_000));
    $totp = new Totp;
    $key = Secret::generate()->bytes();
    $verifier = new TotpVerifier($totp, app(ReplayGuard::class));

    expect($verifier->verify('user:1', $key, $totp->at($key, 6_000_000)))->toBeTrue()
        ->and($verifier->verify('user:1', $key, $totp->at($key, 6_000_000 - 30)))->toBeFalse()
        ->and($verifier->verify('user:2', $key, $totp->at($key, 6_000_000 - 30)))->toBeTrue()
        ->and($verifier->verify('user:1', $key, $totp->at($key, 6_000_000 + 30)))->toBeTrue();
});
