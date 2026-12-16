<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Recovery\RecoveryCodes;
use Simtabi\Laranail\Otp\Events\RecoveryCodeUsed;
use Simtabi\Laranail\Otp\Events\RecoveryCodesRegenerated;

if (! class_exists(RecoveryOwner::class)) {
    class RecoveryOwner extends Model
    {
        use HasOtp;

        protected $table = 'recovery_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    Schema::create('recovery_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
});

function recoveryOwner(string $name = 'Ama'): RecoveryOwner
{
    return RecoveryOwner::create(['name' => $name]);
}

function recovery(): RecoveryCodes
{
    return app(RecoveryCodes::class);
}

it('issues distinct grouped Crockford codes', function (): void {
    $codes = recovery()->issue(recoveryOwner());

    expect($codes)->toHaveCount(8)
        ->and(array_unique($codes))->toHaveCount(8);

    foreach ($codes as $code) {
        expect(preg_match('/^[0-9A-HJKMNP-TV-Z]{5}-[0-9A-HJKMNP-TV-Z]{5}$/', $code))->toBe(1);
    }
});

it('stores a keyed hash and no readable code under the hashed strategy', function (): void {
    $owner = recoveryOwner();
    $codes = recovery()->issue($owner);
    $dump = json_encode(DB::table('otp_recovery_codes')->get()->all(), JSON_THROW_ON_ERROR);

    expect($owner->otpRecoveryCodes()->count())->toBe(8)
        ->and(DB::table('otp_recovery_codes')->whereNotNull('code')->count())->toBe(0);

    foreach ($codes as $code) {
        expect($dump)->not->toContain($code)->not->toContain(str_replace('-', '', $code));
    }
});

it('accepts a code once', function (): void {
    $owner = recoveryOwner();
    $codes = recovery()->issue($owner);

    expect(recovery()->consume($owner, $codes[0]))->toBeTrue()
        ->and(recovery()->consume($owner, $codes[0]))->toBeFalse()
        ->and(recovery()->remaining($owner))->toBe(7)
        ->and(recovery()->consume($owner, $codes[1]))->toBeTrue();
});

it('reads a code as typed: lower case, no hyphen, look-alike letters', function (): void {
    $owner = recoveryOwner();
    $codes = recovery()->issue($owner, count: 40);
    $withZero = collect($codes)->skip(1)->first(fn (string $c): bool => str_contains($c, '0'));

    expect(recovery()->consume($owner, strtolower(str_replace('-', '', $codes[0]))))->toBeTrue()
        ->and($withZero)->not->toBeNull()
        ->and(recovery()->consume($owner, str_replace('0', 'o', $withZero)))->toBeTrue();
});

it('refuses a wrong code, an empty code and another owner\'s code', function (): void {
    $ama = recoveryOwner('Ama');
    $kofi = recoveryOwner('Kofi');
    $codes = recovery()->issue($ama);
    recovery()->issue($kofi);

    expect(recovery()->consume($ama, 'AAAAA-AAAAA'))->toBeFalse()
        ->and(recovery()->consume($ama, ''))->toBeFalse()
        ->and(recovery()->consume($kofi, $codes[0]))->toBeFalse()
        ->and(recovery()->remaining($ama))->toBe(8);
});

it('replaces every earlier code when new ones are issued', function (): void {
    $owner = recoveryOwner();
    $old = recovery()->issue($owner);
    $new = recovery()->issue($owner, count: 4);

    expect($owner->otpRecoveryCodes()->count())->toBe(4)
        ->and(recovery()->consume($owner, $old[0]))->toBeFalse()
        ->and(recovery()->consume($owner, $new[0]))->toBeTrue();
});

it('reveals unused codes only under the reversible strategy, encrypted at rest', function (): void {
    $owner = recoveryOwner();
    $codes = recovery()->issue($owner, count: 3);

    expect(recovery()->reveal($owner))->toBe([]);

    config(['laranail.otp.recovery.strategy' => 'reversible']);
    $codes = recovery()->issue($owner, count: 3);
    recovery()->consume($owner, $codes[0]);

    expect(recovery()->reveal($owner))->toEqualCanonicalizing([$codes[1], $codes[2]])
        ->and(DB::table('otp_recovery_codes')->pluck('code')->implode(''))->not->toContain($codes[1])
        ->and(DB::table('otp_recovery_codes')->pluck('code')->implode(''))->not->toContain(str_replace('-', '', $codes[1]));
});

it('dispatches events that carry no code', function (): void {
    Event::fake([RecoveryCodeUsed::class, RecoveryCodesRegenerated::class]);
    $owner = recoveryOwner();
    $codes = recovery()->issue($owner);
    recovery()->consume($owner, $codes[0]);

    Event::assertDispatched(RecoveryCodesRegenerated::class, fn (RecoveryCodesRegenerated $e): bool => $e->count === 8 && $e->ownerId === (string) $owner->getKey());
    Event::assertDispatched(RecoveryCodeUsed::class, fn (RecoveryCodeUsed $e): bool => $e->remaining === 7);

    foreach ([RecoveryCodeUsed::class, RecoveryCodesRegenerated::class] as $event) {
        foreach ((new ReflectionClass($event))->getProperties() as $property) {
            expect($property->getName())->not->toContain('code')->not->toContain('secret');
        }
    }
});

it('refuses a count under 1 or a length under 8', function (int $count, int $length): void {
    config(['laranail.otp.recovery.length' => $length]);

    recovery()->issue(recoveryOwner(), count: $count);
})->with([[0, 10], [8, 7]])->throws(InvalidArgumentException::class);

it('rolls the recovery table back', function (): void {
    expect(Schema::hasTable('otp_recovery_codes'))->toBeTrue();

    (require dirname(__DIR__, 2) . '/database/migrations/create_otp_recovery_codes_table.php')->down();

    expect(Schema::hasTable('otp_recovery_codes'))->toBeFalse();
});
