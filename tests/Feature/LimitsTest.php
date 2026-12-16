<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Event;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Limits\LimitKind;
use Simtabi\Laranail\Otp\Limits\RateLimited;
use Simtabi\Laranail\Otp\Events\CodeRateLimited;

/**
 * Limits: a resend cooldown, a send ceiling per destination, and a verify lockout per subject.
 */
beforeEach(function (): void {
    config([
        'laranail.otp.limits.enabled'       => true,
        'laranail.otp.limits.cooldown'      => 60,
        'laranail.otp.limits.send_max'      => 3,
        'laranail.otp.limits.send_window'   => 3600,
        'laranail.otp.limits.verify_max'    => 3,
        'laranail.otp.limits.verify_window' => 900,
    ]);
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));
    app('cache')->store('array')->flush();
});

afterEach(fn () => Carbon::setTestNow());

function limits(): Limits
{
    return new Limits(new RateLimiter(app('cache')->store('array')), app('config'), app('events'));
}

function trip(callable $call): ?RateLimited
{
    try {
        $call();
    } catch (RateLimited $e) {
        return $e;
    }

    return null;
}

it('blocks a resend inside the cooldown and says how long to wait', function (): void {
    limits()->send('ama@example.com');
    $blocked = trip(fn () => limits()->send('ama@example.com'));

    expect($blocked)->not->toBeNull()
        ->and($blocked->kind)->toBe(LimitKind::Cooldown)
        ->and($blocked->retryAfter)->toBeGreaterThan(0)->toBeLessThanOrEqual(60);

    Carbon::setTestNow(Carbon::now()->addSeconds(61));
    limits()->send('ama@example.com');
    expect(true)->toBeTrue();
});

it('caps sends per destination in the window, whatever the cooldown', function (): void {
    config(['laranail.otp.limits.cooldown' => 0]);

    for ($i = 0; $i < 3; $i++) {
        limits()->send('ama@example.com');
    }

    $blocked = trip(fn () => limits()->send('ama@example.com'));

    expect($blocked?->kind)->toBe(LimitKind::Send)
        ->and($blocked->retryAfter)->toBeGreaterThan(0);
    limits()->send('kofi@example.com');
});

it('counts each destination on its own, ignoring case and spacing', function (): void {
    limits()->send('ama@example.com');

    expect(trip(fn () => limits()->send('  AMA@example.com ')))->not->toBeNull()
        ->and(trip(fn () => limits()->send('kofi@example.com')))->toBeNull();
});

it('locks a subject out after too many failed verifies and unlocks on success or time', function (): void {
    for ($i = 0; $i < 3; $i++) {
        limits()->ensureCanVerify('user:1');
        limits()->failedVerify('user:1');
    }

    $locked = trip(fn () => limits()->ensureCanVerify('user:1'));

    expect($locked?->kind)->toBe(LimitKind::Verify)->and($locked->retryAfter)->toBeGreaterThan(0)
        ->and(trip(fn () => limits()->ensureCanVerify('user:2')))->toBeNull();

    Carbon::setTestNow(Carbon::now()->addSeconds(901));
    expect(trip(fn () => limits()->ensureCanVerify('user:1')))->toBeNull();

    limits()->failedVerify('user:1');
    limits()->failedVerify('user:1');
    limits()->verified('user:1');
    limits()->failedVerify('user:1');
    expect(trip(fn () => limits()->ensureCanVerify('user:1')))->toBeNull();
});

it('does nothing when disabled, and a zero turns one limit off', function (): void {
    config(['laranail.otp.limits.enabled' => false]);
    limits()->send('ama@example.com');
    expect(trip(fn () => limits()->send('ama@example.com')))->toBeNull();

    config(['laranail.otp.limits.enabled' => true, 'laranail.otp.limits.cooldown' => 0, 'laranail.otp.limits.send_max' => 0]);
    limits()->send('ama@example.com');
    expect(trip(fn () => limits()->send('ama@example.com')))->toBeNull();
});

it('keeps destinations and subjects out of the cache keys and the event', function (): void {
    Event::fake([CodeRateLimited::class]);
    limits()->send('ama@example.com');
    trip(fn () => limits()->send('ama@example.com'));

    $store = app('cache')->store('array')->getStore();
    $keys = array_keys((new ReflectionProperty($store, 'storage'))->getValue($store));

    expect($keys)->not->toBeEmpty();

    foreach ($keys as $key) {
        expect($key)->not->toContain('ama')->not->toContain('example.com');
    }

    Event::assertDispatched(CodeRateLimited::class, fn (CodeRateLimited $e): bool => $e->kind === 'cooldown'
        && $e->retryAfter > 0
        && ! str_contains(json_encode($e, JSON_THROW_ON_ERROR), 'ama'));
});

it('reads its settings on every call and rejects a negative one', function (): void {
    $limits = limits();
    config(['laranail.otp.limits.cooldown' => 0, 'laranail.otp.limits.send_max' => 1]);
    $limits->send('ama@example.com');

    expect(trip(fn () => $limits->send('ama@example.com'))?->kind)->toBe(LimitKind::Send);

    config(['laranail.otp.limits.send_max' => -1]);
    $limits->send('kofi@example.com');
})->throws(InvalidArgumentException::class);

it('answers a limited request with 429 and Retry-After', function (): void {
    limits()->send('ama@example.com');
    $blocked = trip(fn () => limits()->send('ama@example.com'));
    $response = $blocked->render();

    expect($response->getStatusCode())->toBe(429)
        ->and((int) $response->headers->get('Retry-After'))->toBe($blocked->retryAfter);
});
