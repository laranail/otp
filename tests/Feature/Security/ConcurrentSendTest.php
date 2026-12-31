<?php

declare(strict_types=1);

use Illuminate\Cache\RateLimiter;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Limits\LimitKind;
use Simtabi\Laranail\Otp\Limits\RateLimited;

/**
 * Requests that arrive together all read the counters before any of them has written one. The limiter
 * here answers every read that way; only the atomic count `hit()` returns can still tell them apart.
 */
function racingLimits(): Limits
{
    $limiter = new class(app('cache')->store('array')) extends RateLimiter
    {
        public function tooManyAttempts($key, $maxAttempts): bool
        {
            return false;
        }
    };

    return new Limits($limiter, app('config'), app('events'));
}

beforeEach(function (): void {
    config(['laranail.otp.limits.enabled' => true, 'laranail.otp.limits.send_window' => 3600]);
    app('cache')->store('array')->flush();
});

it('lets one of several simultaneous sends through the cooldown', function (): void {
    config(['laranail.otp.limits.cooldown' => 60, 'laranail.otp.limits.send_max' => 5]);
    racingLimits()->send('ama@example.com');

    expect(fn () => racingLimits()->send('ama@example.com'))
        ->toThrow(fn (RateLimited $e) => expect($e->kind)->toBe(LimitKind::Cooldown));
});

it('holds the send ceiling under simultaneous sends', function (): void {
    config(['laranail.otp.limits.cooldown' => 0, 'laranail.otp.limits.send_max' => 2]);
    racingLimits()->send('ama@example.com');
    racingLimits()->send('ama@example.com');

    expect(fn () => racingLimits()->send('ama@example.com'))
        ->toThrow(fn (RateLimited $e) => expect($e->kind)->toBe(LimitKind::Send));
});
