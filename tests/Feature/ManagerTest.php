<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Simtabi\Laranail\Otp\Facades\Otp;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Testing\OtpFake;
use Simtabi\Laranail\Otp\Limits\RateLimited;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use PHPUnit\Framework\ExpectationFailedException;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;
use Simtabi\Laranail\Otp\Delivery\DeliveryException;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;

if (! class_exists(ManagerOwner::class)) {
    class ManagerOwner extends Model
    {
        use HasOtp;

        protected $table = 'manager_owners';

        protected $guarded = [];
    }
}

beforeEach(function (): void {
    Schema::create('manager_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
    config(['laranail.otp.limits.cooldown' => 0, 'laranail.otp.limits.send_max' => 0]);
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));
});

afterEach(fn () => Carbon::setTestNow());

function otp(): OtpContract
{
    return app(OtpContract::class);
}

function capture(string $channel = 'cap'): ArrayChannel
{
    $box = new ArrayChannel;
    app(ChannelRegistry::class)->register($channel, $box);

    return $box;
}

function sendCode(OtpContract $otp, string $to = 'ama@example.com')
{
    return $otp->code()->for('user:7')->purpose('login')->via('cap')->to($to)->send();
}

it('sends a code, verifies it once, and keeps the code out of the result by default', function (): void {
    $box = capture();
    $issued = sendCode(otp());

    expect($issued->code)->toBeNull()
        ->and($issued->destinationHint)->toBe('a***@example.com')
        ->and($box->sent())->toHaveCount(1);

    $code = $box->sent()[0]->code;

    expect(otp()->verify('user:7', 'login')->code($code)->passes())->toBeTrue()
        ->and(otp()->verify('user:7', 'login')->code($code)->passes())->toBeFalse();
});

it('reveals the code only when asked', function (): void {
    capture();
    $issued = otp()->code()->for('user:7')->purpose('login')->via('cap')->to('ama@example.com')->reveal()->send();

    expect($issued->code)->not->toBeNull()
        ->and(otp()->verify('user:7', 'login')->code($issued->code)->passes())->toBeTrue();
});

it('keeps purposes and subjects apart', function (): void {
    $box = capture();
    sendCode(otp());
    $code = $box->sent()[0]->code;

    expect(otp()->verify('user:7', 'email-change')->code($code)->passes())->toBeFalse()
        ->and(otp()->verify('user:8', 'login')->code($code)->passes())->toBeFalse()
        ->and(otp()->verify('user:7', 'login')->code($code)->passes())->toBeTrue();
});

it('takes a model as the subject', function (): void {
    $box = capture();
    $owner = ManagerOwner::create(['name' => 'Ama']);
    otp()->code()->for($owner)->purpose('login')->via('cap')->to('ama@example.com')->send();

    expect(otp()->verify($owner, 'login')->code($box->sent()[0]->code)->passes())->toBeTrue();
});

it('returns a new builder from every setter, so a shared one is safe', function (): void {
    $base = otp()->code()->for('user:7')->purpose('login');
    $a = $base->via('cap');
    $b = $base->via('other');

    expect($a)->not->toBe($base)->and($b)->not->toBe($a);

    $box = capture();
    $a->to('ama@example.com')->send();
    expect($box->sent())->toHaveCount(1);

    expect(fn () => $base->to('x@example.com')->send())->toThrow(LogicException::class);
});

it('refuses impossible builder input at the call', function (callable $call): void {
    $call(otp());
})->with([
    'empty purpose' => [fn (OtpContract $o) => $o->code()->purpose('')],
    'zero minutes'  => [fn (OtpContract $o) => $o->code()->expiresIn(0)],
    'empty subject' => [fn (OtpContract $o) => $o->code()->for('')],
    'group of zero' => [fn (OtpContract $o) => $o->code()->grouped(0)],
])->throws(InvalidArgumentException::class);

it('groups the code for display, and the grouped form still verifies', function (): void {
    $box = capture();
    otp()->code()->for('user:7')->purpose('login')->via('cap')->to('ama@example.com')->grouped(3, '-')->send();
    $shown = $box->sent()[0]->code;

    expect($shown)->toMatch('/^\d{3}-\d{3}$/')
        ->and(otp()->verify('user:7', 'login')->code($shown)->passes())->toBeTrue();
});

it('sets the lifetime per send', function (): void {
    capture();
    $issued = otp()->code()->for('user:7')->purpose('login')->via('cap')->to('ama@example.com')->expiresIn(30)->send();

    expect($issued->expiresAt->getTimestamp() === Carbon::now()->addMinutes(30)->getTimestamp())->toBeTrue()
        ->and((int) DB::table('otps')->count())->toBe(1);
});

it('forgets the code and rethrows when delivery fails', function (): void {
    app(ChannelRegistry::class)->register('bad', new class implements Simtabi\Laranail\Otp\Contracts\Channel
    {
        public function send(Simtabi\Laranail\Otp\Delivery\Message $message): void
        {
            throw new RuntimeException('transport down');
        }
    });

    expect(fn () => otp()->code()->for('user:7')->purpose('login')->via('bad')->to('ama@example.com')->send())->toThrow(DeliveryException::class)
        ->and(DB::table('otps')->count())->toBe(0);
});

it('refuses a resend inside the cooldown before replacing the code held', function (): void {
    config(['laranail.otp.limits.cooldown' => 60]);
    $box = capture();
    sendCode(otp());
    $first = $box->sent()[0]->code;

    expect(fn () => sendCode(otp()))->toThrow(RateLimited::class)
        ->and(otp()->verify('user:7', 'login')->code($first)->passes())->toBeTrue();
});

it('locks verification out after too many wrong codes', function (): void {
    config(['laranail.otp.limits.verify_max' => 2, 'laranail.otp.limits.verify_window' => 900]);
    $box = capture();
    sendCode(otp());
    $right = $box->sent()[0]->code;
    $wrong = $right === '000000' ? '111111' : '000000';

    otp()->verify('user:7', 'login')->code($wrong)->passes();
    otp()->verify('user:7', 'login')->code($wrong)->passes();

    expect(fn () => otp()->verify('user:7', 'login')->code($right)->passes())->toThrow(RateLimited::class);
});

it('still answers the 0.1 facade calls', function (): void {
    $issued = Otp::generate('legacy@example.com');

    expect(Otp::validate('legacy@example.com', $issued->token))->toBeTrue();
});

it('builds a magic link and accepts it once', function (): void {
    Route::get('/m', static fn (): string => 'ok')->name('m.login');
    app('router')->getRoutes()->refreshNameLookups();
    $url = otp()->link()->for('user:7')->purpose('login')->route('m.login')->expiresIn(10)->url();

    expect(otp()->link()->purpose('login')->consume(Request::create($url)))->toBe('user:7')
        ->and(otp()->link()->purpose('login')->consume(Request::create($url)))->toBeNull();
});

it('issues and consumes recovery codes', function (): void {
    $owner = ManagerOwner::create(['name' => 'Ama']);
    $codes = otp()->recovery()->count(4)->issue($owner);

    expect($codes)->toHaveCount(4)
        ->and(otp()->recovery()->consume($owner, $codes[0]))->toBeTrue()
        ->and(otp()->recovery()->remaining($owner))->toBe(3);
});

it('enrols and verifies an authenticator', function (): void {
    $owner = ManagerOwner::create(['name' => 'Ama']);
    $secret = otp()->totp()->digits(6)->period(30)->enroll($owner, 'Phone');
    $time = Carbon::now()->getTimestamp();
    $code = (new Totp($secret->algorithm, $secret->digits, $secret->period))->at($secret->key()->bytes(), $time);

    expect(otp()->totp()->confirm($secret, $code, $time))->toBeTrue()
        ->and(otp()->totp()->verify($owner, $code === '000000' ? '111111' : '000000', $time))->toBeFalse();
});

it('fakes delivery and exposes assertions and the last code', function (): void {
    $fake = Otp::fake();

    expect($fake)->toBeInstanceOf(OtpFake::class);
    $fake->assertNothingSent();

    otp()->code()->for('user:7')->purpose('login')->via('mail')->to('ama@example.com')->send();

    $fake->assertSent(to: 'ama@example.com');
    $fake->assertSent(purpose: 'login');
    $fake->assertSentTimes(1);

    expect(fn () => $fake->assertSent(to: 'nobody@example.com'))->toThrow(ExpectationFailedException::class)
        ->and(otp()->verify('user:7', 'login')->code($fake->lastCode('ama@example.com'))->passes())->toBeTrue();
});

it('does not rate limit under the fake', function (): void {
    config(['laranail.otp.limits.cooldown' => 60]);
    Otp::fake();

    otp()->code()->for('user:7')->purpose('login')->via('mail')->to('ama@example.com')->send();
    otp()->code()->for('user:7')->purpose('login')->via('mail')->to('ama@example.com')->send();

    expect(true)->toBeTrue();
});
