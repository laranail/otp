<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Simtabi\Laranail\Otp\Modes\Mode;
use Illuminate\Support\Facades\Event;
use Simtabi\Laranail\Otp\Events\CodeSent;
use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Delivery\Deliverer;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Simtabi\Laranail\Otp\Facades\Otp as OtpFacade;
use Simtabi\Laranail\Otp\Http\Middleware\ExposeCode;
use Simtabi\Laranail\Otp\Http\Middleware\RequireMode;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry as ChannelRegistryContract;

/**
 * Dev and demo mode: a sandbox that never reaches a real channel, a fixed code, and two middleware.
 */
function resolver(string $driver, string $environment = 'local', ?string $fixed = null, bool $demoActive = false): ModeResolver
{
    config(['laranail.otp.mode.driver' => $driver, 'laranail.otp.mode.fixed_code' => $fixed]);

    return new ModeResolver(app('config'), $environment, static fn (): bool => $demoActive);
}

function fixedCode(): string
{
    return sprintf('%06d', random_int(0, 999_999));
}

function realMessage(): Message
{
    return new Message(destination: 'ama@example.com', code: sprintf('%06d', random_int(0, 999_999)), expiresInMinutes: 10, purpose: 'login', subject: 'user:1');
}

it('is off unless configured', function (): void {
    expect(resolver('off')->mode())->toBe(Mode::Off)
        ->and(resolver('off')->isSandbox())->toBeFalse()
        ->and(resolver('dev')->mode())->toBe(Mode::Dev)
        ->and(resolver('demo')->mode())->toBe(Mode::Demo);
});

it('fails closed outside the allowed environments and says why', function (): void {
    $production = resolver('demo', 'production', fixedCode());

    expect($production->mode())->toBe(Mode::Off)
        ->and($production->fixedCode())->toBeNull()
        ->and($production->problem())->toContain('production');

    config(['laranail.otp.mode.environments' => ['production']]);
    expect((new ModeResolver(app('config'), 'production', static fn (): bool => false))->mode())->toBe(Mode::Demo);
});

it('follows laranail/demo-mode in auto mode, and stays off without it', function (): void {
    expect(resolver('auto', demoActive: true)->mode())->toBe(Mode::Demo)
        ->and(resolver('auto', demoActive: false)->mode())->toBe(Mode::Off);
});

it('refuses an unknown driver', function (): void {
    resolver('staging-ish')->mode();
})->throws(InvalidArgumentException::class);

it('accepts the fixed code in a sandbox only, however it is typed', function (): void {
    $code = fixedCode();
    $demo = resolver('demo', fixed: $code);

    expect($demo->acceptsFixedCode($code))->toBeTrue()
        ->and($demo->acceptsFixedCode(substr($code, 0, 3) . '-' . substr($code, 3)))->toBeTrue()
        ->and($demo->acceptsFixedCode(strrev($code) === $code ? '000000' : strrev($code)))->toBeFalse()
        ->and($demo->acceptsFixedCode(''))->toBeFalse()
        ->and(resolver('off', fixed: $code)->acceptsFixedCode($code))->toBeFalse()
        ->and(resolver('demo', 'production', $code)->acceptsFixedCode($code))->toBeFalse()
        ->and(resolver('demo', fixed: null)->acceptsFixedCode('000000'))->toBeFalse();
});

it('lets the fixed code validate through the store without any stored code', function (): void {
    $code = fixedCode();
    config(['laranail.otp.mode.driver' => 'demo', 'laranail.otp.mode.fixed_code' => $code]);
    app()->detectEnvironment(static fn (): string => 'local');
    app()->forgetInstance('laranail.otp');

    expect(OtpFacade::validate('ama@example.com', $code))->toBeTrue()
        ->and(OtpFacade::validate('ama@example.com', $code))->toBeTrue();

    config(['laranail.otp.mode.driver' => 'off']);
    app()->forgetInstance('laranail.otp');

    expect(OtpFacade::validate('ama@example.com', $code))->toBeFalse();
});

it('captures a message in the outbox and sends nothing in a sandbox', function (): void {
    Event::fake([CodeSent::class]);
    $registry = app(ChannelRegistryContract::class);
    $real = new ArrayChannel;
    $registry->register('real', $real);
    $outbox = new ArrayChannel;

    (new Deliverer($registry, app('events'), resolver('dev'), $outbox))->deliver('real', realMessage());

    expect($real->sent())->toBe([])->and($outbox->sent())->toHaveCount(1);
    Event::assertDispatched(CodeSent::class, fn (CodeSent $e): bool => $e->channel === 'real');
});

it('still sends for real when the mode is off', function (): void {
    $registry = app(ChannelRegistryContract::class);
    $registry->register('real', $real = new ArrayChannel);
    $outbox = new ArrayChannel;

    (new Deliverer($registry, app('events'), resolver('off'), $outbox))->deliver('real', realMessage());

    expect($real->sent())->toHaveCount(1)->and($outbox->sent())->toBe([]);
});

it('exposes the last code in a header in dev mode only', function (): void {
    $outbox = new ArrayChannel;
    $message = realMessage();
    $outbox->send($message);
    $next = static fn (Request $r) => response('ok');

    $dev = (new ExposeCode(resolver('dev'), $outbox))->handle(Request::create('/'), $next);
    $demo = (new ExposeCode(resolver('demo'), $outbox))->handle(Request::create('/'), $next);
    $off = (new ExposeCode(resolver('off'), $outbox))->handle(Request::create('/'), $next);

    expect($dev->headers->get('X-Otp-Code'))->toBe($message->code)
        ->and($dev->headers->get('X-Otp-Mode'))->toBe('dev')
        ->and($demo->headers->get('X-Otp-Code'))->toBeNull()
        ->and($demo->headers->get('X-Otp-Mode'))->toBe('demo')
        ->and($off->headers->get('X-Otp-Mode'))->toBeNull();
});

it('hides a route unless a listed mode is active', function (): void {
    $next = static fn (Request $r) => response('ok');

    expect((new RequireMode(resolver('dev')))->handle(Request::create('/'), $next, 'dev', 'demo')->getContent())->toBe('ok');

    $blocked = static fn () => (new RequireMode(resolver('off')))->handle(Request::create('/'), $next, 'dev');

    expect($blocked)->toThrow(Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
});

it('registers the middleware under vendor-scoped aliases', function (): void {
    $aliases = app('router')->getMiddleware();

    expect($aliases)->toHaveKey('laranail-otp-expose')->toHaveKey('laranail-otp-mode');
});
