<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Illuminate\Support\ServiceProvider;

/**
 * One component per look, a field block, and the two asset components. The wrappers fix the variant
 * and nothing else, so each must render exactly what `input` renders with that variant.
 */
function inputMarkup(string $template): string
{
    return preg_replace('/\s+/', ' ', Blade::render($template));
}

it('renders each look as input with the variant fixed', function (string $look, string $extra): void {
    expect(inputMarkup('<x-laranail-otp::input.' . $look . ' name="code" label="Code" />'))
        ->toBe(inputMarkup('<x-laranail-otp::input name="code" label="Code" variant="' . $look . '" ' . $extra . ' />'));
})->with([
    'grouped'   => ['grouped', ':groups="3"'],
    'segmented' => ['segmented', ''],
    'single'    => ['single', ''],
    'masked'    => ['masked', ''],
]);

it('lets a look take the input props through', function (): void {
    $html = inputMarkup('<x-laranail-otp::input.grouped name="pin" :length="8" :groups="4" separator="-" type="alphanumeric" />');

    expect($html)->toContain('name="pin"')
        ->and($html)->toContain('data-otp-length="8"')
        ->and($html)->toContain('data-otp-groups="4"')
        ->and($html)->toContain('data-otp-separator="-"')
        ->and($html)->toContain('data-otp-type="alphanumeric"');
});

it('keeps the caller\'s class and attributes on a look', function (): void {
    expect(inputMarkup('<x-laranail-otp::input.single class="w-40" data-test="x" />'))
        ->toContain('w-40')
        ->toContain('data-test="x"');
});

it('wraps label, hint, input and error in one field', function (): void {
    $html = inputMarkup('<x-laranail-otp::field name="code" label="Your code" hint="Sent by email" :error="\'Wrong code\'" variant="grouped" />');

    expect($html)->toContain('class="otp-field"')
        ->and($html)->toContain('Your code')
        ->and($html)->toContain('Sent by email')
        ->and($html)->toContain('Wrong code')
        ->and($html)->toContain('data-otp-variant="grouped"')
        ->and($html)->toContain('data-otp-groups="3"')
        ->and($html)->toContain('name="code"');
});

it('points the field at its hint for assistive technology', function (): void {
    $html = inputMarkup('<x-laranail-otp::field name="code" label="Code" hint="Sent by email" />');

    preg_match('/aria-describedby="([^"]*)"/', $html, $m);

    expect($m[1] ?? '')->toContain('otp-code-hint')
        ->and($html)->toContain('id="otp-code-hint"');
});

it('refuses a variant the input does not know', function (): void {
    inputMarkup('<x-laranail-otp::field name="code" variant="circles" />');
})->throws(ViewException::class, 'circles');

it('links the published assets, and renders nothing before they are published', function (): void {
    $directory = public_path('vendor/laranail/otp');
    File::deleteDirectory($directory);

    expect(trim(inputMarkup('<x-laranail-otp::styles /><x-laranail-otp::scripts />')))->toBe('');

    File::ensureDirectoryExists($directory . '/css');
    File::ensureDirectoryExists($directory . '/js');
    File::put($directory . '/css/otp.css', '');
    File::put($directory . '/js/otp.js', '');

    try {
        $html = inputMarkup('<x-laranail-otp::styles /><x-laranail-otp::scripts nonce="abc123" />');

        expect($html)->toContain('<link rel="stylesheet" href="')
            ->and($html)->toContain('vendor/laranail/otp/css/otp.css')
            ->and($html)->toContain('<script type="module"')
            ->and($html)->toContain('vendor/laranail/otp/js/otp.js')
            ->and($html)->toContain('data-otp-auto')
            ->and($html)->toContain('nonce="abc123"');
    } finally {
        File::deleteDirectory($directory);
    }
});

it('publishes the views so an application can own the markup', function (): void {
    $groups = ServiceProvider::publishableGroups();

    expect($groups)->toContain('laranail::otp-views');

    $paths = ServiceProvider::pathsToPublish(null, 'laranail::otp-views');

    expect($paths)->not->toBeEmpty();
});
