<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;

/**
 * The Alpine engine renders the same field with directives instead of data-otp-input, so otp.js never
 * mounts it twice. The committed fixtures are what the browser tests load, so both engines are tested
 * against the markup Blade really produces. Regenerate them with OTP_WRITE_FIXTURES=1.
 */
function engineMarkup(string $engine, string $look, bool $autosubmit = false): string
{
    $html = Blade::render(
        '<form action="/verify" method="post"><x-laranail-otp::input name="code" label="Your code" :variant="$look" :groups="$look === \'grouped\' ? 3 : null" :engine="$engine" :autosubmit="$autosubmit" /></form>',
        ['look' => $look, 'engine' => $engine, 'autosubmit' => $autosubmit],
    );

    return trim(preg_replace('/>\s+</', ">\n<", preg_replace('/[ \t]+/', ' ', $html))) . "\n";
}

it('renders directives for alpine and keeps otp.js away from it', function (): void {
    $html = engineMarkup('alpine', 'segmented');

    expect($html)
        ->toContain('x-data="laranailOtp(')
        ->toContain('data-otp-alpine')
        ->toContain('<template x-for=')
        ->toContain('data-otp-field')
        ->not->toContain('data-otp-input')
        ->not->toContain('data-otp-autosubmit');
});

it('renders no template for the single-field looks', function (string $look): void {
    expect(engineMarkup('alpine', $look))
        ->not->toContain('<template')
        ->toContain('x-on:input="fieldInput($event.target)"');
})->with(['grouped', 'single', 'masked']);

it('hands the options to the plugin as data, not as code', function (): void {
    $html = engineMarkup('alpine', 'grouped', true);

    expect($html)->toContain('laranailOtp(JSON.parse(');

    preg_match("/JSON\\.parse\\('(.*?)'\\)\\)/", $html, $m);
    $options = json_decode(str_replace('\\u0022', '"', $m[1] ?? ''), true);

    expect($options)->toBeArray()
        ->and($options['autosubmit'])->toBeTrue()
        ->and($options['groups'])->toBe(3)
        ->and($options['variant'])->toBe('grouped');
});

it('chooses the engine from config, and the prop wins', function (): void {
    config()->set('laranail.otp.ui.engine', 'alpine');

    expect(Blade::render('<x-laranail-otp::input name="code" />'))->toContain('x-data="laranailOtp(')
        ->and(Blade::render('<x-laranail-otp::input name="code" engine="vanilla" />'))->toContain('data-otp-input');

    config()->set('laranail.otp.ui.engine', 'vanilla');

    expect(Blade::render('<x-laranail-otp::input name="code" />'))->toContain('data-otp-input')
        ->and(Blade::render('<x-laranail-otp::input name="code" engine="alpine" />'))->toContain('x-data="laranailOtp(');
});

it('refuses an engine it does not know', function (): void {
    Blade::render('<x-laranail-otp::input name="code" engine="react" />');
})->throws(Throwable::class, 'react');

it('keeps the committed browser fixtures in step with the markup', function (string $engine, string $look, bool $autosubmit): void {
    $path = dirname(__DIR__) . '/fixtures/' . $engine . '-' . $look . ($autosubmit ? '-autosubmit' : '') . '.html';
    $html = engineMarkup($engine, $look, $autosubmit);

    if (getenv('OTP_WRITE_FIXTURES') === '1') {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $html);
    }

    expect(File::exists($path))->toBeTrue('missing fixture ' . basename($path))
        ->and(File::get($path))->toBe($html);
})->with([
    ['vanilla', 'segmented', false],
    ['alpine', 'segmented', false],
    ['vanilla', 'grouped', false],
    ['alpine', 'grouped', false],
    ['vanilla', 'single', false],
    ['alpine', 'single', false],
    ['vanilla', 'segmented', true],
    ['alpine', 'segmented', true],
]);

it('styles both engines: the custom properties reach every root hook a component renders', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/assets/css/otp.css');
    preg_match('/^([^{]*)\{[^}]*--otp-cell-size/m', $css, $m);
    $selector = $m[1] ?? '';

    expect($selector)->not->toBe('');

    foreach (['vanilla' => 'data-otp-input', 'alpine' => 'data-otp-alpine'] as $engine => $hook) {
        expect(engineMarkup($engine, 'segmented'))->toContain($hook)
            ->and($selector)->toContain('[' . $hook . ']');
    }
});

it('draws a box around the single-field looks, so the field reads as an input', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/assets/css/otp.css');
    $rules = [];
    preg_match_all('/([^{}]+)\{([^}]*)\}/', $css, $all, PREG_SET_ORDER);

    foreach ($all as [, $selector, $body]) {
        $rules[trim($selector)] = $body;
    }

    foreach (['grouped', 'single', 'masked'] as $look) {
        $matching = array_filter($rules, static fn (string $body, string $selector): bool => str_contains($selector, "[data-otp-variant='{$look}'] [data-otp-field]") && str_contains($body, 'border:'), ARRAY_FILTER_USE_BOTH);

        expect($matching)->not->toBeEmpty("no border rule for the {$look} look");
    }
});
