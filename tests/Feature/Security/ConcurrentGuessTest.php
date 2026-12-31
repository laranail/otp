<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Builders\VerifyBuilder;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Limits\RateLimited;

/**
 * Guesses that arrive together all read the failure count before any of them has added to it.
 */
it('does not compare a delivered code once the atomic count is spent', function (): void {
    config(['laranail.otp.limits.enabled' => true, 'laranail.otp.limits.verify_max' => 2]);
    $limiter = new class(app('cache')->store('array')) extends RateLimiter
    {
        public function tooManyAttempts($key, $maxAttempts): bool
        {
            return false;
        }
    };
    $limits = new Limits($limiter, app('config'), app('events'));
    $code = (string) Otp::generate('login:ama')->token;
    $verify = new VerifyBuilder(app('laranail.otp.store'), $limits, app(Dispatcher::class), 'ama', 'login');

    expect($verify->code('wrong!')->passes())->toBeFalse()
        ->and($verify->code('wrong!')->passes())->toBeFalse()
        ->and(fn () => $verify->code($code)->passes())->toThrow(RateLimited::class);
});
