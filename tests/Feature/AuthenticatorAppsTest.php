<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApp;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApps;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;

if (! class_exists(AppOwner::class)) {
    class AppOwner extends Model
    {
        use HasOtp;

        protected $table = 'app_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    Schema::create('app_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
});

function appOwner(): AppOwner
{
    return AppOwner::create(['name' => 'Ama']);
}

it('ships the common apps, and a generic profile for any other', function (): void {
    $apps = app(OtpContract::class)->apps();

    foreach (['google-authenticator', 'microsoft-authenticator', '1password', 'bitwarden', 'aegis', '2fas', 'freeotp', 'proton-authenticator', 'apple-passwords', 'generic'] as $key) {
        expect($apps->has($key))->toBeTrue($key);
    }

    expect(count($apps->all()))->toBeGreaterThanOrEqual(10);
});

it('knows what a strict app accepts and what a standard one accepts', function (): void {
    $apps = app(OtpContract::class)->apps();
    $google = $apps->get('google-authenticator');

    expect($google->supports(Algorithm::Sha1, 6, 30))->toBeTrue()
        ->and($google->supports(Algorithm::Sha256, 6, 30))->toBeFalse()
        ->and($google->supports(Algorithm::Sha1, 8, 30))->toBeFalse()
        ->and($google->supports(Algorithm::Sha1, 6, 60))->toBeFalse()
        ->and($apps->get('aegis')->supports(Algorithm::Sha512, 8, 45))->toBeTrue();
});

it('lets an application add an app and replace a built-in', function (): void {
    $apps = new AuthenticatorApps;
    $apps->register(new AuthenticatorApp('acme-auth', 'Acme Auth', [Algorithm::Sha1, Algorithm::Sha256], [6, 8], [30]));
    $apps->register(new AuthenticatorApp('acme-auth', 'Acme Auth 2', [Algorithm::Sha1], [6], [30]));

    expect($apps->has('acme-auth'))->toBeTrue()
        ->and($apps->get('acme-auth')->name)->toBe('Acme Auth 2')
        ->and($apps->get('acme-auth')->supports(Algorithm::Sha256, 6, 30))->toBeFalse()
        ->and($apps->get('missing'))->toBeNull();
});

it('refuses an app with an empty key or no parameters', function (callable $make): void {
    $make();
})->with([
    'empty key'     => [fn () => new AuthenticatorApp('', 'X', [Algorithm::Sha1], [6], [30])],
    'no algorithms' => [fn () => new AuthenticatorApp('x', 'X', [], [6], [30])],
    'no digits'     => [fn () => new AuthenticatorApp('x', 'X', [Algorithm::Sha1], [], [30])],
    'empty periods' => [fn () => new AuthenticatorApp('x', 'X', [Algorithm::Sha1], [6], [])],
])->throws(InvalidArgumentException::class);

it('enrols for an app only with settings that app accepts', function (): void {
    $otp = app(OtpContract::class);
    $secret = $otp->totp()->forApp('google-authenticator')->enroll(appOwner(), 'Phone');

    expect($secret->digits)->toBe(6)->and($secret->period)->toBe(30);

    expect(fn () => $otp->totp()->forApp('google-authenticator')->digits(8)->enroll(appOwner()))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $otp->totp()->forApp('google-authenticator')->algorithm('sha256')->enroll(appOwner()))->toThrow(InvalidArgumentException::class)
        ->and($otp->totp()->forApp('aegis')->digits(8)->period(60)->algorithm('sha256')->enroll(appOwner())->digits)->toBe(8);
});

it('names an unknown app instead of ignoring it', function (): void {
    app(OtpContract::class)->totp()->forApp('no-such-app');
})->throws(InvalidArgumentException::class);

it('builds the setup URI an app scans, from the stored settings', function (): void {
    $secret = app(OtpContract::class)->totp()->digits(8)->enroll(appOwner(), 'Phone');
    $uri = app(OtpContract::class)->totp()->uri($secret, 'ama@example.com', 'Acme');

    expect($uri)->toStartWith('otpauth://totp/Acme:ama%40example.com?')
        ->and($uri)->toContain('digits=8')->toContain('issuer=Acme')->toContain('secret=' . $secret->key()->base32());
});
