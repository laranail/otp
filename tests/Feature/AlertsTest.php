<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Alerts\AlertKind;
use Illuminate\Support\Facades\Notification;
use Simtabi\Laranail\Otp\Events\CodeVerified;
use Simtabi\Laranail\Otp\Alerts\SecurityAlert;
use Simtabi\Laranail\Otp\Events\SecretRemoved;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Simtabi\Laranail\Otp\Events\SecretEnrolled;
use Simtabi\Laranail\Otp\Events\SecretConfirmed;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;
use Simtabi\Laranail\Otp\Events\CodeVerificationFailed;

if (! class_exists(AlertOwner::class)) {
    class AlertOwner extends Model
    {
        use HasOtp;
        use Notifiable;

        protected $table = 'alert_owners';

        protected $guarded = [];

        public function routeNotificationForMail(): string
        {
            return 'ama@example.com';
        }
    }
}

beforeEach(function (): void {
    Schema::create('alert_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
    config(['laranail.otp.limits.enabled' => false]);
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));
});

afterEach(fn () => Carbon::setTestNow());

function alertOwner(): AlertOwner
{
    return AlertOwner::create(['name' => 'Ama']);
}

function otpm(): OtpContract
{
    return app(OtpContract::class);
}

it('tells the owner when a recovery code is used or the set is replaced, when alerts are on', function (): void {
    config(['laranail.otp.alerts.enabled' => true]);
    Notification::fake();
    $owner = alertOwner();

    $codes = otpm()->recovery()->issue($owner);
    Notification::assertSentTo($owner, SecurityAlert::class, fn (SecurityAlert $n): bool => $n->kind === AlertKind::RecoveryCodesRegenerated);

    otpm()->recovery()->consume($owner, $codes[0]);
    Notification::assertSentTo($owner, SecurityAlert::class, fn (SecurityAlert $n): bool => $n->kind === AlertKind::RecoveryCodeUsed);
});

it('tells the owner when an authenticator is added or removed', function (): void {
    config(['laranail.otp.alerts.enabled' => true]);
    Notification::fake();
    $owner = alertOwner();
    $secret = otpm()->totp()->enroll($owner, 'Phone');
    Notification::assertNothingSent();

    $time = Carbon::now()->getTimestamp();
    $code = (new Totp($secret->algorithm, $secret->digits, $secret->period))->at($secret->key()->bytes(), $time);
    otpm()->totp()->confirm($secret, $code, $time);
    Notification::assertSentTo($owner, SecurityAlert::class, fn (SecurityAlert $n): bool => $n->kind === AlertKind::AuthenticatorAdded);

    app(Simtabi\Laranail\Otp\Secrets\SecretManager::class)->remove($secret);
    Notification::assertSentTo($owner, SecurityAlert::class, fn (SecurityAlert $n): bool => $n->kind === AlertKind::AuthenticatorRemoved);
});

it('sends nothing by default, and nothing in a sandbox', function (): void {
    Notification::fake();
    $owner = alertOwner();
    otpm()->recovery()->issue($owner);
    Notification::assertNothingSent();

    config(['laranail.otp.alerts.enabled' => true, 'laranail.otp.mode.driver' => 'dev']);
    app()->forgetInstance(Simtabi\Laranail\Otp\Modes\ModeResolver::class);
    otpm()->recovery()->issue($owner);
    Notification::assertNothingSent();
});

it('ignores an owner that cannot be notified or found', function (): void {
    config(['laranail.otp.alerts.enabled' => true]);
    Notification::fake();
    $listener = app(Simtabi\Laranail\Otp\Alerts\SecurityAlerts::class);

    $listener->handle(new Simtabi\Laranail\Otp\Events\RecoveryCodeUsed('Not\\A\\Model', '1', 3));
    $listener->handle(new Simtabi\Laranail\Otp\Events\RecoveryCodeUsed(AlertOwner::class, '9999', 3));

    Notification::assertNothingSent();
});

it('words the alert without any code or secret', function (): void {
    $mail = (new SecurityAlert(AlertKind::RecoveryCodeUsed))->toMail(alertOwner());
    $text = implode(' ', array_map('strval', [$mail->subject, ...$mail->introLines]));

    expect($text)->toContain('recovery code')->and(strlen($text))->toBeLessThan(400);
});

it('dispatches secret and verification events that carry no secret or code', function (): void {
    Event::fake([SecretEnrolled::class, SecretConfirmed::class, SecretRemoved::class, CodeVerified::class, CodeVerificationFailed::class]);
    $owner = alertOwner();
    $secret = otpm()->totp()->enroll($owner);
    Event::assertDispatched(SecretEnrolled::class, fn (SecretEnrolled $e): bool => $e->ownerId === (string) $owner->getKey() && $e->type === 'totp');

    $time = Carbon::now()->getTimestamp();
    $code = (new Totp($secret->algorithm, $secret->digits, $secret->period))->at($secret->key()->bytes(), $time);
    otpm()->totp()->confirm($secret, $code, $time);
    Event::assertDispatched(SecretConfirmed::class);

    app(Simtabi\Laranail\Otp\Secrets\SecretManager::class)->remove($secret);
    Event::assertDispatched(SecretRemoved::class);

    $box = new ArrayChannel;
    app(ChannelRegistry::class)->register('cap', $box);
    otpm()->code()->for('user:7')->purpose('login')->via('cap')->to('ama@example.com')->send();
    otpm()->verify('user:7', 'login')->code($box->sent()[0]->code === '000000' ? '111111' : '000000')->passes();
    Event::assertDispatched(CodeVerificationFailed::class, fn (CodeVerificationFailed $e): bool => $e->purpose === 'login');
    otpm()->verify('user:7', 'login')->code($box->sent()[0]->code)->passes();
    Event::assertDispatched(CodeVerified::class, fn (CodeVerified $e): bool => $e->purpose === 'login');

    foreach ([SecretEnrolled::class, SecretConfirmed::class, SecretRemoved::class, CodeVerified::class, CodeVerificationFailed::class] as $event) {
        foreach ((new ReflectionClass($event))->getProperties() as $property) {
            expect($property->getName())->not->toContain('code')->not->toContain('secret_key')->not->toContain('token');
        }
    }
});
