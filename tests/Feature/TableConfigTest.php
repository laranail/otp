<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Simtabi\Laranail\Otp\Models\Otp;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;

/**
 * The code table is configurable, so an application that already holds one-time codes in a table of its own keeps it.
 */
function migration(string $file): object
{
    return require dirname(__DIR__, 2) . '/database/migrations/' . $file;
}

function createOtpMigration(): string
{
    return basename((string) glob(dirname(__DIR__, 2) . '/database/migrations/*create_otps_table.php')[0]);
}

it('defaults to the otps table on the default connection', function (): void {
    expect((new Otp)->getTable())->toBe('otps')
        ->and((new Otp)->getConnectionName())->toBeNull();
});

it('issues and consumes codes in a table of the applications choosing', function (): void {
    Schema::create('app_one_time_codes', function (Blueprint $table): void {
        $table->id();
        $table->string('identifier')->index();
        $table->string('token');
        $table->unsignedSmallInteger('attempts')->default(0);
        $table->timestamp('expires_at')->index();
        $table->timestamps();
    });
    config(['laranail.otp.table' => 'app_one_time_codes', 'laranail.otp.limits.cooldown' => 0]);

    $issued = app(OtpContract::class)->generate('ama@example.com');

    expect(DB::table('app_one_time_codes')->count())->toBe(1)
        ->and(DB::table('otps')->count())->toBe(0)
        ->and(app(OtpContract::class)->validate('ama@example.com', $issued->token))->toBeTrue()
        ->and(DB::table('app_one_time_codes')->count())->toBe(0);
});

it('creates and drops the configured table in its migrations, and leaves an existing one alone', function (): void {
    config(['laranail.otp.table' => 'custom_otps']);
    $create = migration(createOtpMigration());
    $update = migration(basename((string) glob(dirname(__DIR__, 2) . '/database/migrations/*add_attempts.php')[0]));

    $create->up();
    $update->up();

    expect(Schema::hasTable('custom_otps'))->toBeTrue()
        ->and(Schema::hasColumn('custom_otps', 'attempts'))->toBeTrue();

    $create->up();   // a table that exists is left as it is
    DB::table('custom_otps')->insert(['identifier' => 'x', 'token' => bin2hex(random_bytes(8)), 'expires_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    $create->up();
    expect(DB::table('custom_otps')->count())->toBe(1);

    $update->down();
    expect(Schema::hasColumn('custom_otps', 'attempts'))->toBeFalse();
    $create->down();
    expect(Schema::hasTable('custom_otps'))->toBeFalse();
});

it('reads the connection from the configuration', function (): void {
    config(['laranail.otp.connection' => 'elsewhere']);
    $name = (new Otp)->getConnectionName();
    config(['laranail.otp.connection' => null]);

    expect($name)->toBe('elsewhere');
});

it('lets a store run over a model of the callers choosing', function (): void {
    Schema::create('subclass_codes', function (Blueprint $table): void {
        $table->id();
        $table->string('identifier')->index();
        $table->string('token');
        $table->unsignedSmallInteger('attempts')->default(0);
        $table->timestamp('expires_at')->index();
        $table->timestamps();
    });

    $model = new class extends Otp
    {
        public function getTable(): string
        {
            return 'subclass_codes';
        }
    };

    $store = new Simtabi\Laranail\Otp\Codes\CodeStore(
        settings: static fn (): Simtabi\Laranail\Otp\Codes\Settings => new Simtabi\Laranail\Otp\Codes\Settings(length: 6, validity: 10, characters: '0123456789', maxAttempts: 5, key: 'k'),
        model: $model::class,
    );

    $issued = $store->generate('ama@example.com');

    expect($issued)->toBeInstanceOf($model::class)
        ->and(DB::table('subclass_codes')->count())->toBe(1)
        ->and(DB::table('otps')->count())->toBe(0)
        ->and($store->validate('ama@example.com', 'nope00'))->toBeFalse()
        ->and($store->validate('ama@example.com', $issued->token))->toBeTrue()
        ->and(DB::table('subclass_codes')->count())->toBe(0);

    $store->generate('ama@example.com');
    $store->forget('ama@example.com');
    expect(DB::table('subclass_codes')->count())->toBe(0);
});

it('rolls every migration back and forward again', function (): void {
    $tables = ['otps', 'otp_secrets', 'otp_recovery_codes'];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue($table);
    }

    $this->artisan('migrate:rollback', ['--path' => dirname(__DIR__, 2) . '/database/migrations', '--realpath' => true])->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeFalse($table);
    }

    $this->artisan('migrate', ['--path' => dirname(__DIR__, 2) . '/database/migrations', '--realpath' => true])->assertSuccessful();

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue($table);
    }
});
