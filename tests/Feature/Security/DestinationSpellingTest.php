<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Limits\RateLimited;

/**
 * One phone number written another way is the same number to the gateway, so it is the same to the limits.
 */
beforeEach(function (): void {
    config(['laranail.otp.limits.enabled' => true, 'laranail.otp.limits.cooldown' => 60]);
    app('cache')->flush();
});

it('applies the cooldown to a phone number however it is punctuated', function (string $again): void {
    app(Limits::class)->send('+254700123456');

    expect(fn () => app(Limits::class)->send($again))->toThrow(RateLimited::class);
})->with(['+254 700 123456', '+254-700-123-456', '(+254) 700.123.456', '254700123456']);

it('keeps distinct numbers and distinct non-phone destinations apart', function (): void {
    app(Limits::class)->send('+254700123456');
    app(Limits::class)->send('+254700123457');
    app(Limits::class)->send('ama.k@example.com');
    app(Limits::class)->send('amak@example.com');
    app(Limits::class)->send('channel-1');
    app(Limits::class)->send('channel1');

    expect(true)->toBeTrue();
});
