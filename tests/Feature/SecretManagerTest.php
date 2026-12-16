<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Algorithms\Hotp;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Eloquent\SecretType;
use Illuminate\Contracts\Encryption\Encrypter;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Simtabi\Laranail\Otp\Secrets\SecretManager;

if (! class_exists(SecretOwner::class)) {
    class SecretOwner extends Model
    {
        use HasOtp;

        protected $table = 'secret_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    Schema::create('secret_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
});

function owner(string $name = 'Ama'): SecretOwner
{
    return SecretOwner::create(['name' => $name]);
}

function manager(): SecretManager
{
    return app(SecretManager::class);
}

function codeFor(OtpSecret $secret, int $time): string
{
    return (new Totp($secret->algorithm, $secret->digits, $secret->period))->at($secret->key()->bytes(), $time);
}

it('enrolls an unconfirmed secret that is encrypted at rest and hidden from arrays', function (): void {
    $secret = manager()->enroll(owner(), label: 'Phone');
    $raw = DB::table('otp_secrets')->where('id', $secret->id)->value('secret');

    expect($secret->confirmed_at)->toBeNull()
        ->and($secret->type)->toBe(SecretType::Totp)
        ->and($raw)->not->toContain($secret->key()->base32())
        ->and(Crypt::decryptString($raw))->toBe($secret->key()->base32())
        ->and($secret->toArray())->not->toHaveKey('secret');
});

it('refuses an unconfirmed secret and confirms it with a right code only', function (): void {
    $owner = owner();
    $secret = manager()->enroll($owner);
    $time = 1_700_000_010;

    expect(manager()->verify($owner, codeFor($secret, $time), time: $time))->toBeFalse()
        ->and(manager()->confirm($secret, codeFor($secret, $time) === '000000' ? '111111' : '000000', time: $time))->toBeFalse()
        ->and($secret->fresh()->confirmed_at)->toBeNull()
        ->and(manager()->confirm($secret, codeFor($secret, $time), time: $time))->toBeTrue()
        ->and($secret->fresh()->confirmed_at)->not->toBeNull();
});

it('accepts a confirmed secret once and refuses the replay', function (): void {
    $owner = owner();
    $secret = manager()->enroll($owner);
    $time = 1_700_000_010;
    manager()->confirm($secret, codeFor($secret, $time), time: $time);

    $next = codeFor($secret, $time + 30);

    expect(manager()->verify($owner, $next, time: $time + 30))->toBeTrue()
        ->and(manager()->verify($owner, $next, time: $time + 30))->toBeFalse();
});

it('verifies against any of an owner\'s secrets, and each replays on its own', function (): void {
    $owner = owner();
    $time = 1_700_000_010;
    $phone = manager()->enroll($owner, label: 'Phone');
    $watch = manager()->enroll($owner, label: 'Watch', algorithm: Algorithm::Sha256, digits: 8);
    manager()->confirm($phone, codeFor($phone, $time), time: $time);
    manager()->confirm($watch, codeFor($watch, $time), time: $time);
    $later = $time + 300;

    expect($owner->otpSecrets()->count())->toBe(2)
        ->and(manager()->verify($owner, codeFor($watch, $later), time: $later))->toBeTrue()
        ->and(manager()->verify($owner, codeFor($phone, $later), time: $later))->toBeTrue()
        ->and(manager()->verify($owner, codeFor($watch, $later), time: $later))->toBeFalse();
});

it('does not verify a code against another owner\'s secret', function (): void {
    $time = 1_700_000_010;
    $ama = owner('Ama');
    $kofi = owner('Kofi');
    $secret = manager()->enroll($ama);
    manager()->confirm($secret, codeFor($secret, $time), time: $time);
    $later = codeFor($secret, $time + 300);

    expect(manager()->verify($kofi, $later, time: $time + 300))->toBeFalse();
});

it('counts HOTP secrets forward and refuses a used counter', function (): void {
    $owner = owner();
    $secret = manager()->enrollHotp($owner);
    $hotp = new Hotp($secret->algorithm, $secret->digits);
    $key = $secret->key()->bytes();

    expect($secret->type)->toBe(SecretType::Hotp)
        ->and(manager()->confirm($secret, $hotp->generate($key, 0)))->toBeTrue()
        ->and($secret->fresh()->counter)->toBe(1)
        ->and(manager()->verify($owner, $hotp->generate($key, 0)))->toBeFalse()
        ->and(manager()->verify($owner, $hotp->generate($key, 4), lookAhead: 10))->toBeTrue()
        ->and($secret->fresh()->counter)->toBe(5)
        ->and(manager()->verify($owner, $hotp->generate($key, 30), lookAhead: 10))->toBeFalse();
});

it('lets only one of two requests with a stale counter advance an HOTP secret', function (): void {
    $owner = owner();
    $secret = manager()->enrollHotp($owner);
    $code = (new Hotp($secret->algorithm, $secret->digits))->generate($secret->key()->bytes(), 0);
    $first = OtpSecret::query()->find($secret->id);
    $second = OtpSecret::query()->find($secret->id);

    expect(manager()->verifySecret($first, $code))->toBeTrue()
        ->and(manager()->verifySecret($second, $code))->toBeFalse()
        ->and($secret->fresh()->counter)->toBe(1);
});

it('removes a secret', function (): void {
    $owner = owner();
    $secret = manager()->enroll($owner);

    manager()->remove($secret);

    expect($owner->otpSecrets()->count())->toBe(0);
});

it('reads secrets written under a previous application key', function (): void {
    $owner = owner();
    $secret = manager()->enroll($owner);
    $plain = $secret->key()->base32();
    $old = config('app.key');

    config([
        'app.key'           => 'base64:' . base64_encode(random_bytes(32)),
        'app.previous_keys' => [$old],
    ]);
    app()->forgetInstance('encrypter');
    app()->forgetInstance(Encrypter::class);
    Crypt::clearResolvedInstance('encrypter');
    Model::encryptUsing(null);

    expect(OtpSecret::query()->find($secret->id)->key()->base32())->toBe($plain);
});

it('fails closed when the key cannot decrypt a stored secret', function (): void {
    $owner = owner();
    $secret = manager()->enroll($owner);
    $time = 1_700_000_010;
    manager()->confirm($secret, codeFor($secret, $time), time: $time);

    config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
    app()->forgetInstance('encrypter');
    app()->forgetInstance(Encrypter::class);
    Crypt::clearResolvedInstance('encrypter');
    Model::encryptUsing(null);

    expect(manager()->verify($owner, '123456', time: $time + 300))->toBeFalse();
});

it('rolls the secrets table back', function (): void {
    expect(Schema::hasTable('otp_secrets'))->toBeTrue();

    $migration = require dirname(__DIR__, 2) . '/database/migrations/create_otp_secrets_table.php';
    $migration->down();

    expect(Schema::hasTable('otp_secrets'))->toBeFalse();
});
