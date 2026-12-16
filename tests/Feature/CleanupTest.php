<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Simtabi\Laranail\Otp\Models\Otp;
use Simtabi\Laranail\Otp\Cleanup\Cleaner;
use Illuminate\Console\Scheduling\Schedule;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Eloquent\OtpRecoveryCode;

/**
 * Cleanup: expired codes and links, spent recovery codes and abandoned enrolments are removed after a grace period.
 */
beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));
    config(['laranail.otp.cleanup.grace_minutes' => 60, 'laranail.otp.cleanup.recovery_days' => 30, 'laranail.otp.cleanup.unconfirmed_hours' => 24]);
});

afterEach(fn () => Carbon::setTestNow());

function cleaner(): Cleaner
{
    return app(Cleaner::class);
}

function seedOtp(string $id, Carbon $expires): void
{
    Otp::create(['identifier' => $id, 'token' => bin2hex(random_bytes(8)), 'expires_at' => $expires]);
}

function seedSecret(string $owner, ?Carbon $confirmed, Carbon $created): OtpSecret
{
    $secret = OtpSecret::create(['owner_type' => 'u', 'owner_id' => $owner, 'type' => 'totp', 'secret' => Simtabi\Laranail\Otp\Algorithms\Secret::generate()->base32(), 'algorithm' => 'sha1', 'digits' => 6, 'period' => 30, 'counter' => 0, 'confirmed_at' => $confirmed]);
    $secret->forceFill(['created_at' => $created])->save();

    return $secret;
}

function seedRecovery(string $hash, ?Carbon $used): void
{
    OtpRecoveryCode::create(['owner_type' => 'u', 'owner_id' => '1', 'code_hash' => $hash, 'used_at' => $used]);
}

it('removes codes and links expired past the grace period and keeps the rest', function (): void {
    seedOtp('old', Carbon::now()->subHours(2));
    seedOtp('just-expired', Carbon::now()->subMinutes(10));
    seedOtp('active', Carbon::now()->addMinutes(5));

    $report = cleaner()->prune();

    expect($report->otps)->toBe(1)
        ->and(DB::table('otps')->pluck('identifier')->sort()->values()->all())->toBe(['active', 'just-expired']);
});

it('removes spent recovery codes after the retention and keeps unused and recent ones', function (): void {
    seedRecovery('a', Carbon::now()->subDays(40));
    seedRecovery('b', Carbon::now()->subDays(2));
    seedRecovery('c', null);

    $report = cleaner()->prune();

    expect($report->recoveryCodes)->toBe(1)
        ->and(DB::table('otp_recovery_codes')->pluck('code_hash')->sort()->values()->all())->toBe(['b', 'c']);
});

it('removes abandoned enrolments and keeps confirmed and recent ones', function (): void {
    seedSecret('1', null, Carbon::now()->subDays(3));
    seedSecret('2', Carbon::now()->subDays(3), Carbon::now()->subDays(3));
    seedSecret('3', null, Carbon::now()->subHours(2));

    $report = cleaner()->prune();

    expect($report->secrets)->toBe(1)
        ->and(DB::table('otp_secrets')->pluck('owner_id')->sort()->values()->all())->toBe(['2', '3']);
});

it('previews the same counts without deleting anything', function (): void {
    seedOtp('old', Carbon::now()->subHours(2));
    seedRecovery('a', Carbon::now()->subDays(40));
    seedSecret('1', null, Carbon::now()->subDays(3));

    $preview = cleaner()->preview();

    expect($preview->total())->toBe(3)
        ->and(DB::table('otps')->count())->toBe(1)
        ->and(DB::table('otp_recovery_codes')->count())->toBe(1)
        ->and(DB::table('otp_secrets')->count())->toBe(1)
        ->and(cleaner()->prune()->total())->toBe(3)
        ->and(cleaner()->prune()->total())->toBe(0);
});

it('rejects a negative setting', function (): void {
    config(['laranail.otp.cleanup.grace_minutes' => -1]);

    cleaner()->prune();
})->throws(InvalidArgumentException::class);

it('runs from an artisan command that can only preview', function (): void {
    seedOtp('old', Carbon::now()->subHours(2));

    $this->artisan('laranail::otp.prune', ['--preview' => true])->expectsOutputToContain('1')->assertExitCode(0);
    expect(DB::table('otps')->count())->toBe(1);

    $this->artisan('laranail::otp.prune')->assertExitCode(0);
    expect(DB::table('otps')->count())->toBe(0);
});

it('schedules itself daily only when asked', function (): void {
    config(['laranail.otp.cleanup.schedule' => true]);
    app()->forgetInstance(Schedule::class);
    $on = collect(app(Schedule::class)->events())->contains(fn ($e): bool => str_contains((string) $e->command, 'laranail::otp.prune'));

    config(['laranail.otp.cleanup.schedule' => false]);
    app()->forgetInstance(Schedule::class);
    $off = collect(app(Schedule::class)->events())->contains(fn ($e): bool => str_contains((string) $e->command, 'laranail::otp.prune'));

    expect($on)->toBeTrue()->and($off)->toBeFalse();
});
