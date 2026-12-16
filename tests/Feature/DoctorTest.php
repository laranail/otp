<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Simtabi\Laranail\Otp\Doctor\Doctor;
use Simtabi\Laranail\Otp\Doctor\Severity;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;

/**
 * The doctor reads configuration and the local database only: it never touches the network.
 */
beforeEach(function (): void {
    config([
        'cache.default'                 => 'file',
        'cache.stores.file.driver'      => 'file',
        'laranail.otp.length'           => 6,
        'laranail.otp.max_attempts'     => 5,
        'laranail.otp.limits.enabled'   => true,
        'laranail.otp.mode.driver'      => 'off',
        'laranail.otp.cleanup.schedule' => true,
    ]);
    app(ChannelRegistry::class)->register('cap', new ArrayChannel);
});

function codes(): array
{
    return array_map(static fn ($f): string => $f->check, app(Doctor::class)->run()->findings);
}

it('finds nothing wrong with a healthy setup, and says how many checks it made', function (): void {
    $report = app(Doctor::class)->run();

    expect($report->findings)->toBe([])
        ->and($report->checks)->toBe(8)
        ->and($report->failed())->toBeFalse();
});

it('fails when there is no application key, because secrets are encrypted with it', function (): void {
    config(['app.key' => '']);
    $report = app(Doctor::class)->run();

    expect(codes())->toBe(['app-key'])
        ->and($report->findings[0]->severity)->toBe(Severity::Fail)
        ->and($report->failed())->toBeTrue();
});

it('fails for each missing table the package would use', function (): void {
    Schema::drop('otp_recovery_codes');

    expect(codes())->toBe(['tables'])
        ->and(app(Doctor::class)->run()->findings[0]->message)->toContain('otp_recovery_codes');
});

it('ignores a table the application chose not to migrate', function (): void {
    Schema::drop('otp_recovery_codes');
    config(['laranail.otp.recovery.migrate' => false]);

    expect(codes())->toBe([]);
});

it('warns when a sandbox mode was requested where it is not allowed', function (): void {
    config(['laranail.otp.mode.driver' => 'dev', 'laranail.otp.mode.environments' => ['nowhere']]);

    expect(codes())->toBe(['mode']);
});

it('warns when the cache cannot hold limits and replay guards between requests', function (string $driver): void {
    config(['cache.default' => 'probe', 'cache.stores.probe.driver' => $driver]);

    expect(codes())->toBe(['cache']);
})->with(['array', 'null']);

it('warns when no delivery channel is registered', function (): void {
    $registry = new Simtabi\Laranail\Otp\Delivery\ChannelRegistry;
    app()->instance(ChannelRegistry::class, $registry);
    app()->forgetInstance(Doctor::class);

    expect(codes())->toBe(['channels']);
});

it('warns about expired rows nobody is pruning, and stays quiet once pruning is scheduled', function (): void {
    Simtabi\Laranail\Otp\Models\Otp::create(['identifier' => 'old', 'token' => bin2hex(random_bytes(8)), 'expires_at' => now()->subDays(2)]);

    config(['laranail.otp.cleanup.schedule' => false]);
    expect(codes())->toBe(['prune']);

    config(['laranail.otp.cleanup.schedule' => true]);
    expect(codes())->toBe([]);
});

it('does not warn about pruning when there is nothing to prune', function (): void {
    config(['laranail.otp.cleanup.schedule' => false]);

    expect(codes())->toBe([]);
});

it('warns about settings that weaken the codes', function (array $set): void {
    config($set);

    expect(codes())->toBe(['settings']);
})->with([
    'short code'         => [['laranail.otp.length' => 4]],
    'unlimited attempts' => [['laranail.otp.max_attempts' => 0]],
]);

it('warns when limits are switched off', function (): void {
    config(['laranail.otp.limits.enabled' => false]);

    expect(codes())->toBe(['limits']);
});

it('reports through the command and exits non-zero only for a failure, or any finding with --strict', function (): void {
    $this->artisan('laranail::otp.doctor')->expectsOutputToContain('8 checks')->assertExitCode(0);

    config(['laranail.otp.length' => 4]);
    $this->artisan('laranail::otp.doctor')->expectsOutputToContain('settings')->assertExitCode(0);
    $this->artisan('laranail::otp.doctor', ['--strict' => true])->assertExitCode(1);

    config(['app.key' => '']);
    $this->artisan('laranail::otp.doctor')->expectsOutputToContain('app-key')->assertExitCode(1);
});
