<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;

/**
 * Two requests that issue at once both delete before either inserts. The other request's row is
 * slipped in at that point here.
 */
it('leaves one live code when two are issued at once', function (): void {
    $other = false;

    OtpModel::creating(function () use (&$other): void {
        if (! $other) {
            $other = true;
            Otp::generate('login:ama');
        }
    });

    $latest = Otp::generate('login:ama');

    expect(OtpModel::query()->where('identifier', 'login:ama')->count())->toBe(1)
        ->and(Otp::validate('login:ama', (string) $latest->token))->toBeTrue();
});
