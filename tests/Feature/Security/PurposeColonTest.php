<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Facades\Otp;

/**
 * A code is filed under `purpose:subject`, so a purpose with a colon could read another pair's code.
 */
it('does not let a purpose with a colon reach another subject\'s code', function (): void {
    app('cache')->flush();
    $code = (string) Otp::generate('login:team:ama')->token;

    expect(Otp::verify('ama', 'login:team')->code($code)->passes())->toBeFalse()
        ->and(Otp::verify('team:ama', 'login')->code($code)->passes())->toBeTrue();
});
