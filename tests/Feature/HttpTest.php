<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Rules\ValidOtp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Validator;
use Simtabi\Laranail\Otp\Eloquent\HasOtp;
use Simtabi\Laranail\Otp\Rules\OtpFormat;
use Illuminate\Validation\ValidationException;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Simtabi\Laranail\Otp\Http\Data\SendOtpData;
use Simtabi\Laranail\Otp\Http\Data\VerifyOtpData;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;
use Simtabi\Laranail\Otp\Http\Requests\SendOtpRequest;
use Simtabi\Laranail\Otp\Http\Requests\VerifyOtpRequest;

if (! class_exists(HttpOwner::class)) {
    class HttpOwner extends Model
    {
        use HasOtp;

        protected $table = 'http_owners';

        protected $guarded = [];
    }

    class TestVerifyRequest extends VerifyOtpRequest
    {
        protected function subject(): string
        {
            return 'user:7';
        }

        protected function purpose(): string
        {
            return 'login';
        }
    }

    class TestSendRequest extends SendOtpRequest
    {
        protected function subject(): string
        {
            return 'user:7';
        }

        protected function purpose(): string
        {
            return 'login';
        }

        protected function channel(): string
        {
            return 'cap';
        }
    }
}

beforeEach(function (): void {
    Schema::create('http_owners', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });
    config(['laranail.otp.limits.cooldown' => 0, 'laranail.otp.limits.send_max' => 0]);
});

function fails(string $code, array $rules): ?string
{
    $v = Validator::make(['code' => $code], ['code' => $rules]);

    return $v->fails() ? $v->errors()->first('code') : null;
}

function formRequest(string $class, array $input): object
{
    $r = $class::create('/', 'POST', $input);
    $r->setContainer(app())->setRedirector(app('redirect'));

    return $r;
}

function sentCode(): string
{
    $box = new ArrayChannel;
    app(ChannelRegistry::class)->register('cap', $box);
    app(OtpContract::class)->code()->for('user:7')->purpose('login')->via('cap')->to('ama@example.com')->send();

    return $box->sent()[0]->code;
}

it('checks only the shape in OtpFormat, tolerating the separators people type', function (): void {
    $rule = app(OtpFormat::class);

    expect(fails('123456', [$rule]))->toBeNull()
        ->and(fails('123 456', [$rule]))->toBeNull()
        ->and(fails('123-456', [$rule]))->toBeNull()
        ->and(fails('12345', [$rule]))->not->toBeNull()
        ->and(fails('1234567', [$rule]))->not->toBeNull()
        ->and(fails('12345a', [$rule]))->not->toBeNull()
        ->and(fails('', ['required', $rule]))->not->toBeNull();
});

it('rejects a non-string in OtpFormat', function (): void {
    $v = Validator::make(['code' => ['1', '2']], ['code' => [app(OtpFormat::class)]]);

    expect($v->fails())->toBeTrue();
});

it('follows the configured alphabet', function (): void {
    config(['laranail.otp.characters' => 'crockford', 'laranail.otp.length' => 8]);
    $rule = app(OtpFormat::class);

    expect(fails('ABCD2345', [$rule]))->toBeNull()
        ->and(fails('abcd-2345', [$rule]))->toBeNull()
        ->and(fails('ABCD234U', [$rule]))->not->toBeNull();
});

it('is available as a rule string', function (): void {
    $v = Validator::make(['code' => '123456'], ['code' => 'otp_format']);
    $bad = Validator::make(['code' => 'abc'], ['code' => 'otp_format']);

    expect($v->fails())->toBeFalse()->and($bad->fails())->toBeTrue();
});

it('verifies and consumes a delivered code with ValidOtp, with one message for every failure', function (): void {
    $code = sentCode();
    $rule = ValidOtp::code('user:7', 'login');
    $wrong = $code === '000000' ? '111111' : '000000';

    $message = fails($wrong, [$rule]);

    expect($message)->not->toBeNull()
        ->and(fails($code, [$rule]))->toBeNull()
        ->and(fails($code, [$rule]))->toBe($message)
        ->and(fails('123456', [ValidOtp::code('user:9', 'login')]))->toBe($message)
        ->and($message)->toBe('The code is invalid or has expired.');
});

it('gives the same message when the subject is locked out', function (): void {
    config(['laranail.otp.limits.verify_max' => 1, 'laranail.otp.limits.verify_window' => 900]);
    $code = sentCode();
    $wrong = $code === '000000' ? '111111' : '000000';
    $rule = ValidOtp::code('user:7', 'login');

    $first = fails($wrong, [$rule]);

    expect(fails($code, [$rule]))->toBe($first);
});

it('verifies an authenticator code and a recovery code the same way', function (): void {
    $owner = HttpOwner::create(['name' => 'Ama']);
    $secret = app(OtpContract::class)->totp()->enroll($owner);
    $time = now()->getTimestamp();
    $totp = (new Simtabi\Laranail\Otp\Algorithms\Totp($secret->algorithm, $secret->digits, $secret->period))->at($secret->key()->bytes(), $time);
    app(OtpContract::class)->totp()->confirm($secret, $totp, $time);
    $recovery = app(OtpContract::class)->recovery()->issue($owner)[0];

    expect(fails($recovery, [ValidOtp::recovery($owner)]))->toBeNull()
        ->and(fails($recovery, [ValidOtp::recovery($owner)]))->not->toBeNull()
        ->and(fails($totp === '000000' ? '111111' : '000000', [ValidOtp::totp($owner)]))->not->toBeNull();
});

it('validates a verify request and hands back data', function (): void {
    $r = formRequest(TestVerifyRequest::class, ['code' => '123 456']);
    $r->validateResolved();
    $data = $r->toData();

    expect($data)->toBeInstanceOf(VerifyOtpData::class)
        ->and($data->subject)->toBe('user:7')->and($data->purpose)->toBe('login')->and($data->code)->toBe('123 456');
});

it('answers every bad verify input with one message', function (array $input): void {
    $messages = [];

    try {
        formRequest(TestVerifyRequest::class, $input)->validateResolved();
    } catch (ValidationException $e) {
        $messages = $e->errors()['code'] ?? [];
    }

    expect($messages)->toBe([__('laranail/otp::validation.invalid')]);
})->with([[[]], [['code' => '']], [['code' => '12']], [['code' => 'abcdef']], [['code' => ['1']]]]);

it('validates a send request and hands back data', function (): void {
    $r = formRequest(TestSendRequest::class, ['destination' => 'ama@example.com']);
    $r->validateResolved();
    $data = $r->toData();

    expect($data)->toBeInstanceOf(SendOtpData::class)
        ->and($data->channel)->toBe('cap')->and($data->destination)->toBe('ama@example.com')->and($data->purpose)->toBe('login');

    expect(fn () => formRequest(TestSendRequest::class, [])->validateResolved())->toThrow(ValidationException::class);
});

it('authorizes by default and can be overridden', function (): void {
    expect(formRequest(TestVerifyRequest::class, [])->authorize())->toBeTrue();
});
