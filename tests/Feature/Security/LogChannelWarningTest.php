<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Doctor\Doctor;

it('warns that the log delivery channel writes codes to the log', function (): void {
    config(['laranail.otp.delivery.log' => true]);

    $checks = array_map(static fn ($finding): string => $finding->check, app(Doctor::class)->run()->findings);

    expect($checks)->toContain('log-channel');
});
