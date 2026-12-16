<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Algorithms\Hotp;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Illuminate\Contracts\Cache\Repository;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Replay\CacheReplayGuard;
use Simtabi\Laranail\Otp\Verification\TotpVerifier;

/**
 * A time step is accepted once per subject; a wrong code never burns one.
 */
function replayGuard(): ReplayGuard
{
    return new CacheReplayGuard(cache: app(Repository::class), ttl: 150);
}

it('claims a step once per subject', function (): void {
    $guard = replayGuard();

    expect($guard->claim('ama@example.com', 100))->toBeTrue()
        ->and($guard->claim('ama@example.com', 100))->toBeFalse()
        ->and($guard->claim('ama@example.com', 101))->toBeTrue()
        ->and($guard->claim('kofi@example.com', 100))->toBeTrue();
});

it('lets a step be claimed again once the claim has expired', function (): void {
    $guard = replayGuard();
    $guard->claim('ama@example.com', 100);

    $this->travel(151)->seconds();

    expect($guard->claim('ama@example.com', 100))->toBeTrue();
});

it('keeps the subject out of the cache key', function (): void {
    $cache = Mockery::mock(Repository::class);
    $cache->shouldReceive('add')->once()
        ->withArgs(fn (string $key, mixed $value, mixed $ttl): bool => ! str_contains($key, 'ama@example.com') && str_starts_with($key, 'laranail.otp.replay.'))
        ->andReturn(true);

    expect((new CacheReplayGuard(cache: $cache, ttl: 150))->claim('ama@example.com', 100))->toBeTrue();
});

it('accepts a code once and refuses the same code again', function (): void {
    $verifier = new TotpVerifier(new Totp, replayGuard());
    $key = Secret::generate()->bytes();
    $code = (new Totp)->at($key, 1_700_000_010);

    expect($verifier->verify('ama@example.com', $key, $code, time: 1_700_000_010))->toBeTrue()
        ->and($verifier->verify('ama@example.com', $key, $code, time: 1_700_000_010))->toBeFalse()
        ->and($verifier->verify('ama@example.com', $key, $code, time: 1_700_000_020))->toBeFalse();
});

it('accepts each window neighbour once', function (): void {
    $verifier = new TotpVerifier(new Totp, replayGuard());
    $key = Secret::generate()->bytes();
    $before = (new Totp)->at($key, 1_700_000_010 - 30);
    $after = (new Totp)->at($key, 1_700_000_010 + 30);

    expect($verifier->verify('ama@example.com', $key, $before, time: 1_700_000_010))->toBeTrue()
        ->and($verifier->verify('ama@example.com', $key, $before, time: 1_700_000_010))->toBeFalse()
        ->and($verifier->verify('ama@example.com', $key, $after, time: 1_700_000_010))->toBeTrue();
});

it('does not burn a step on a wrong code', function (): void {
    $verifier = new TotpVerifier(new Totp, replayGuard());
    $key = Secret::generate()->bytes();
    $right = (new Totp)->at($key, 1_700_000_010);
    $wrong = $right === '000000' ? '111111' : '000000';

    expect($verifier->verify('ama@example.com', $key, $wrong, time: 1_700_000_010))->toBeFalse()
        ->and($verifier->verify('ama@example.com', $key, $right, time: 1_700_000_010))->toBeTrue();
});

it('uses the framework clock when no time is given', function (): void {
    $this->travelTo(Carbon::createFromTimestampUTC(1_700_000_010));
    $verifier = new TotpVerifier(new Totp, replayGuard());
    $key = Secret::generate()->bytes();

    expect($verifier->verify('ama@example.com', $key, (new Totp)->at($key, 1_700_000_010)))->toBeTrue();
});

it('resolves a replay guard from the container', function (): void {
    expect(app(ReplayGuard::class))->toBeInstanceOf(CacheReplayGuard::class);
});

it('resynchronises a counter from two consecutive codes', function (): void {
    $hotp = new Hotp;
    $key = Secret::generate()->bytes();

    expect($hotp->resync($key, $hotp->generate($key, 12), $hotp->generate($key, 13), counter: 5, window: 20))->toBe(14)
        ->and($hotp->resync($key, $hotp->generate($key, 12), $hotp->generate($key, 14), counter: 5, window: 20))->toBeNull()
        ->and($hotp->resync($key, $hotp->generate($key, 40), $hotp->generate($key, 41), counter: 5, window: 20))->toBeNull()
        ->and($hotp->resync($key, $hotp->generate($key, 4), $hotp->generate($key, 5), counter: 5, window: 20))->toBeNull();
});
