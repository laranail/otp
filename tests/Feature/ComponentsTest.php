<?php

declare(strict_types=1);

use Illuminate\View\ViewException;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Blade;

/**
 * Headless components: real inputs that work without JavaScript, semantic markup, caller attributes merged.
 */
function renderBlade(string $template): string
{
    return Blade::render($template);
}

it('registers its views and component prefix in the live registries', function (): void {
    expect(View::getFinder()->getHints())->toHaveKey('laranail/otp')
        ->and(view()->exists('laranail/otp::components.input'))->toBeTrue();
});

it('renders a real input that submits without JavaScript', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" label="Enter your code" />');

    expect($html)->toContain('name="code"')
        ->and($html)->toContain('maxlength="6"')
        ->and($html)->toContain('inputmode="numeric"')
        ->and($html)->toContain('autocomplete="one-time-code"')
        ->and($html)->toContain('role="group"')
        ->and($html)->toContain('data-otp-input')
        ->and($html)->toContain('data-otp-variant="segmented"');
});

it('ties the group to its label and the field to the error', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" id="login" label="Code" error="The code is invalid or has expired." />');

    expect($html)->toContain('aria-labelledby="login-label"')
        ->and($html)->toContain('id="login-label"')
        ->and($html)->toContain('aria-invalid="true"')
        ->and($html)->toContain('aria-describedby="login-error"')
        ->and($html)->toContain('id="login-error"')
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->toContain('The code is invalid or has expired.');
});

it('uses a text keyboard for alphanumeric codes and carries the length', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" type="alphanumeric" :length="8" />');

    expect($html)->toContain('inputmode="text"')
        ->and($html)->toContain('maxlength="8"')
        ->and($html)->toContain('data-otp-length="8"');
});

it('describes the style, grouping and behaviour in data attributes', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" variant="grouped" :groups="3" separator="-" autosubmit autofocus />');

    expect($html)->toContain('data-otp-variant="grouped"')
        ->and($html)->toContain('data-otp-groups="3"')
        ->and($html)->toContain('data-otp-separator="-"')
        ->and($html)->toContain('data-otp-autosubmit')
        ->and($html)->toContain('autofocus');
});

it('masks a masked field and refuses an unknown style', function (): void {
    expect(renderBlade('<x-laranail-otp::input name="code" variant="masked" />'))->toContain('type="password"');
    expect(fn () => renderBlade('<x-laranail-otp::input name="code" variant="rainbow" />'))->toThrow(ViewException::class, 'Unknown OTP input variant [rainbow]');
});

it('merges the caller class and attributes', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" class="my-field" data-test="x" />');

    expect($html)->toContain('my-field')->and($html)->toContain('data-test="x"');
});

it('prefills a value but never an arbitrary one into the markup unescaped', function (): void {
    $html = renderBlade('<x-laranail-otp::input name="code" value=\'"><script>alert(1)</script>\' />');

    expect($html)->not->toContain('<script>alert(1)</script>');
});

it('renders a resend control seeded by the server', function (): void {
    $html = renderBlade('<x-laranail-otp::resend action="/otp/resend" :retry-after="42" />');

    expect($html)->toContain('data-otp-resend')
        ->and($html)->toContain('data-otp-retry-after="42"')
        ->and($html)->toContain('formaction="/otp/resend"')
        ->and($html)->toContain('aria-live="polite"');
});

it('renders a complete verify form around the field', function (): void {
    $html = renderBlade('<x-laranail-otp::form action="/verify" name="code" :retry-after="0" resend="/resend" />');

    expect($html)->toContain('<form')
        ->and($html)->toContain('action="/verify"')
        ->and($html)->toContain('method="POST"')
        ->and($html)->toContain('name="code"')
        ->and($html)->toContain('type="submit"')
        ->and($html)->toContain('data-otp-resend');
});

it('shows the setup key grouped for reading, with the uri, and a host-rendered image when given', function (): void {
    $key = 'ABCDEFGHIJKLMNOP';
    $html = Blade::render('<x-laranail-otp::qr :secret="$key" uri="otpauth://totp/Acme:ama" :svg="$svg" />', ['key' => $key, 'svg' => '<svg data-qr></svg>']);
    $plain = Blade::render('<x-laranail-otp::qr :secret="$key" uri="otpauth://totp/x" />', ['key' => $key]);

    expect($plain)->toContain('ABCD EFGH IJKL MNOP')
        ->and($plain)->toContain('otpauth://totp/x')
        ->and($plain)->not->toContain('<svg')
        ->and($html)->toContain('<svg data-qr></svg>');
});

it('lists recovery codes with copy and download hooks', function (): void {
    $html = Blade::render('<x-laranail-otp::recovery-codes :codes="$codes" />', ['codes' => ['aaaa-1111', 'bbbb-2222']]);

    expect($html)->toContain('aaaa-1111')->and($html)->toContain('bbbb-2222')
        ->and($html)->toContain('data-otp-copy')
        ->and($html)->toContain('data-otp-download')
        ->and(substr_count($html, '<li'))->toBe(2);
});

it('offers a recovery code beside the code field without JavaScript', function (): void {
    $html = renderBlade('<x-laranail-otp::challenge action="/challenge" />');

    expect($html)->toContain('name="code"')
        ->and($html)->toContain('name="recovery_code"')
        ->and($html)->toContain('<details');
});
