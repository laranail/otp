<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Services\OtpService;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;

/**
 * Behaviour added by the 2026-12-07 audit: findings F-001 to F-006 and F-013.
 */
function freshOtpService(): OtpService
{
    app()->forgetInstance('laranail.otp');
    Otp::clearResolvedInstance('laranail.otp');

    return app('laranail.otp');
}

function wrongCodeFor(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

it('accepts numeric settings that arrive as strings, as .env values do (F-001)', function (): void {
    config(['laranail.otp.length' => '8', 'laranail.otp.validity' => '15', 'laranail.otp.max_attempts' => '3']);

    $otp = freshOtpService()->generate('ama@example.com');

    expect($otp->token)->toHaveLength(8)
        ->and($otp->expires_at->diffInMinutes(now(), absolute: true))->toEqualWithDelta(15, 0.1);
});

it('passes env strings through the shipped config for the provider to validate (F-001)', function (): void {
    putenv('OTP_LENGTH=8');
    putenv('OTP_MAX_ATTEMPTS=3');

    try {
        $config = require dirname(__DIR__, 2) . '/config/otp.php';
    } finally {
        putenv('OTP_LENGTH');
        putenv('OTP_MAX_ATTEMPTS');
    }

    config(['laranail.otp' => $config]);
    $service = freshOtpService();

    expect($service->generate('ama@example.com')->token)->toHaveLength(8)
        ->and($config['validity'])->toBe(10);
});

it('rejects a numeric setting with trailing text instead of truncating it (F-001)', function (): void {
    putenv('OTP_LENGTH=8abc');

    try {
        $config = require dirname(__DIR__, 2) . '/config/otp.php';
    } finally {
        putenv('OTP_LENGTH');
    }

    config(['laranail.otp' => $config]);
    freshOtpService();
})->throws(InvalidArgumentException::class, '[laranail.otp.length] must be a positive integer');

it('rejects a setting that is not a positive integer with a clear message (F-001)', function (): void {
    config(['laranail.otp.length' => '0']);

    freshOtpService();
})->throws(InvalidArgumentException::class, '[laranail.otp.length] must be a positive integer');

it('deletes a code after the configured number of wrong guesses (F-002)', function (): void {
    config(['laranail.otp.max_attempts' => 3]);
    $service = freshOtpService();
    $otp = $service->generate('kofi@example.com');
    $wrong = wrongCodeFor($otp->token);

    foreach (range(1, 3) as $ignored) {
        expect($service->validate('kofi@example.com', $wrong))->toBeFalse();
    }

    expect($service->validate('kofi@example.com', $otp->token))->toBeFalse()
        ->and(OtpModel::query()->where('identifier', 'kofi@example.com')->count())->toBe(0);
});

it('still accepts the right code before the limit is reached (F-002)', function (): void {
    config(['laranail.otp.max_attempts' => 3]);
    $service = freshOtpService();
    $otp = $service->generate('kofi@example.com');

    $service->validate('kofi@example.com', wrongCodeFor($otp->token));
    $service->validate('kofi@example.com', wrongCodeFor($otp->token));

    expect($service->validate('kofi@example.com', $otp->token))->toBeTrue();
});

it('counts wrong guesses per identifier, not across identifiers (F-002)', function (): void {
    config(['laranail.otp.max_attempts' => 2]);
    $service = freshOtpService();
    $mine = $service->generate('ama@example.com');
    $service->generate('kofi@example.com');

    $service->validate('kofi@example.com', '999999');
    $service->validate('kofi@example.com', '999999');

    expect($service->validate('ama@example.com', $mine->token))->toBeTrue();
});

it('cancels earlier codes when a new one is generated (F-003)', function (): void {
    $first = Otp::generate('ama@example.com');
    $second = Otp::generate('ama@example.com');

    expect(OtpModel::query()->where('identifier', 'ama@example.com')->count())->toBe(1)
        ->and(Otp::validate('ama@example.com', $second->token))->toBeTrue();
});

it('consumes a code with one conditional delete, so two validations cannot both succeed (F-004, F-006)', function (): void {
    $otp = Otp::generate('ama@example.com');

    DB::enableQueryLog();
    DB::flushQueryLog();
    $first = Otp::validate('ama@example.com', $otp->token);
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($first)->toBeTrue()
        ->and(Otp::validate('ama@example.com', $otp->token))->toBeFalse()
        ->and($queries->filter(fn (string $sql): bool => str_starts_with(strtolower($sql), 'delete'))->count())->toBe(1)
        ->and($queries->contains(fn (string $sql): bool => str_contains(strtolower($sql), 'exists')))->toBeFalse()
        ->and($queries->contains(fn (string $sql): bool => str_starts_with(strtolower($sql), 'select')))->toBeFalse();
});

it('reserves an attempt before comparing the code, so parallel guesses cannot exceed the limit (F-002)', function (): void {
    $otp = Otp::generate('ama@example.com');

    DB::enableQueryLog();
    DB::flushQueryLog();
    Otp::validate('ama@example.com', wrongCodeFor($otp->token));
    // Identifier quoting differs by grammar (double quotes, backticks), so compare without it.
    $queries = collect(DB::getQueryLog())->pluck('query')->map(fn (string $sql): string => str_replace(['"', '`'], '', strtolower($sql)));
    DB::disableQueryLog();

    // Each request must win a bounded increment before it may compare a code. Comparing first
    // lets any number of concurrent guesses run while the counter still reads zero.
    expect($queries->first())->toStartWith('update')
        ->and($queries->first())->toContain('attempts < ?');
});

it('refuses to compare a code once the attempt budget is reserved, even the right one (F-002)', function (): void {
    config(['laranail.otp.max_attempts' => 3]);
    $service = freshOtpService();
    $otp = $service->generate('ama@example.com');

    // As if three concurrent guesses had each reserved an attempt and not yet finished.
    OtpModel::query()->where('identifier', 'ama@example.com')->update(['attempts' => 3]);

    expect($service->validate('ama@example.com', $otp->token))->toBeFalse()
        ->and(OtpModel::query()->where('identifier', 'ama@example.com')->count())->toBe(0);
});

it('does not count a guess against an expired code (F-002)', function (): void {
    $otp = Otp::generate('ama@example.com');
    OtpModel::query()->where('identifier', 'ama@example.com')->update(['expires_at' => now()->subMinute()]);

    Otp::validate('ama@example.com', wrongCodeFor($otp->token));

    expect(OtpModel::query()->where('identifier', 'ama@example.com')->value('attempts'))->toBe(0);
});

it('generates valid tokens of the right length from a multibyte character set (F-005)', function (): void {
    config(['laranail.otp.characters' => 'ÄÖÜ']);

    $token = freshOtpService()->generate('ama@example.com')->token;

    expect(mb_check_encoding($token, 'UTF-8'))->toBeTrue()
        ->and(mb_strlen($token))->toBe(6)
        ->and(preg_match('/^[ÄÖÜ]{6}$/u', $token))->toBe(1);
});

it('validates a code drawn from a multibyte character set (F-005)', function (): void {
    config(['laranail.otp.characters' => 'ÄÖÜ']);
    $service = freshOtpService();

    $otp = $service->generate('ama@example.com');

    expect($service->validate('ama@example.com', $otp->token))->toBeTrue();
});

it('stores a keyed hash of the code, not the code or a reversible form of it (F-013)', function (): void {
    $otp = Otp::generate('ama@example.com');

    $stored = DB::table('otps')->where('identifier', 'ama@example.com')->value('token');

    expect($stored)->not->toBe($otp->token)
        ->and($stored)->toMatch('/^[0-9a-f]{64}$/')
        ->and(fn () => decrypt($stored))->toThrow(Illuminate\Contracts\Encryption\DecryptException::class);
});

it('binds the code to its identifier, so it fails for any other identifier (F-013)', function (): void {
    $otp = Otp::generate('ama@example.com');
    Otp::generate('kofi@example.com');

    expect(Otp::validate('kofi@example.com', $otp->token))->toBeFalse();
});

it('returns the plain code on the generated model without marking it dirty (F-013)', function (): void {
    $otp = Otp::generate('ama@example.com');

    expect($otp->token)->toMatch('/^\d{6}$/')
        ->and($otp->isDirty('token'))->toBeFalse()
        ->and($otp->fresh()->token)->not->toBe($otp->token);
});
