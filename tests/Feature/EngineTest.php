<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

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
})->throws(ViewException::class, 'react');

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

it('keeps the nine-character alphanumeric fixtures in step with the markup', function (string $engine): void {
    $path = dirname(__DIR__) . '/fixtures/' . $engine . '-alnum9.html';
    $html = trim(preg_replace('/>\s+</', ">\n<", preg_replace('/[ \t]+/', ' ', Blade::render(
        '<form action="/verify" method="post"><x-laranail-otp::input name="code" label="Your code" type="alphanumeric" :length="9" :groups="3" :engine="$engine" /></form>',
        ['engine' => $engine],
    )))) . "\n";

    if (getenv('OTP_WRITE_FIXTURES') === '1') {
        File::put($path, $html);
    }

    expect(File::exists($path))->toBeTrue('missing fixture ' . basename($path))
        ->and(File::get($path))->toBe($html);
})->with(['vanilla', 'alpine']);

it('follows the issued codes: length and type come from the config unless given', function (): void {
    config()->set('laranail.otp.length', 8);
    config()->set('laranail.otp.characters', 'alphanumeric');

    expect(Blade::render('<x-laranail-otp::input name="code" />'))
        ->toContain('data-otp-length="8"')->toContain('data-otp-type="alphanumeric"')->toContain('data-otp-case="upper"')
        ->and(Blade::render('<x-laranail-otp::input name="code" :length="4" type="numeric" />'))
        ->toContain('data-otp-length="4"')->toContain('data-otp-type="numeric"')->toContain('data-otp-case="preserve"');

    config()->set('laranail.otp.characters', 'crockford');
    expect(Blade::render('<x-laranail-otp::input name="code" />'))->toContain('data-otp-type="crockford"');

    config()->set('laranail.otp.characters', '0123456789');
    expect(Blade::render('<x-laranail-otp::input name="code" />'))->toContain('data-otp-type="numeric"');
});

it('renders the new types, case, size, theme and accent on both engines', function (string $engine): void {
    $html = Blade::render('<x-laranail-otp::input name="code" type="crockford" :length="9" case="lower" size="lg" theme="pill" accent="#7c3aed" :engine="$engine" />', ['engine' => $engine]);

    expect($html)->toContain('data-otp-type="crockford"')->toContain('data-otp-case="lower"')
        ->toContain('data-otp-size="lg"')->toContain('data-otp-theme="pill"')
        ->toContain('--otp-length: 9; --otp-accent: #7c3aed')->toContain('autocapitalize="characters"');
})->with(['vanilla', 'alpine']);

it('refuses a case, size, theme, type or accent it does not know', function (string $attributes, string $needle): void {
    expect(fn () => Blade::render('<x-laranail-otp::input name="code" ' . $attributes . ' />'))
        ->toThrow(ViewException::class, $needle);
})->with([
    'case'   => ['case="shout"', 'shout'],
    'size'   => ['size="huge"', 'huge'],
    'theme'  => ['theme="neon"', 'neon'],
    'type'   => ['type="hex"', 'hex'],
    'length' => [':length="0"', 'positive'],
    'accent' => ['accent="red;} body{display:none"', 'not a CSS colour'],
]);

it('offers every theme and size the component accepts as a stylesheet rule', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/assets/css/otp.css');

    foreach (['filled', 'underline', 'pill'] as $theme) {
        expect($css)->toContain("[data-otp-theme='{$theme}']");
    }

    foreach (['sm', 'lg'] as $size) {
        expect($css)->toContain("[data-otp-size='{$size}']");
    }
});

it('lets cells shrink and derives its colours from the page, so it needs no setting', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/assets/css/otp.css');

    expect($css)->toMatch('/\.otp-cell \{[^}]*flex: 1 1 0;[^}]*min-inline-size: 0;/s')
        ->and($css)->toContain('color-mix(in srgb, currentColor')
        ->and($css)->toContain('prefers-color-scheme: dark')
        ->and($css)->toContain('forced-colors: active');
});

it('renders the placeholder, mask, reveal, status and fill options on both engines', function (string $engine): void {
    $html = Blade::render(
        '<x-laranail-otp::input name="code" :engine="$engine" fill mask reveal live gate placeholder="-" :groups="3" separator="–" />',
        ['engine' => $engine],
    );

    expect($html)->toContain('data-otp-fill')
        ->and($html)->toContain('data-otp-mask')
        ->and($html)->toContain('otp-reveal')
        ->and($html)->toContain('otp-status')
        ->and($html)->toContain('Waiting for a code.');
})->with(['vanilla', 'alpine']);

it('offers the joined and keycap themes and rejects an unknown one', function (): void {
    foreach (['joined', 'keycap'] as $theme) {
        expect(Blade::render('<x-laranail-otp::input name="c" theme="' . $theme . '" />'))->toContain('data-otp-theme="' . $theme . '"');
    }

    expect(fn () => Blade::render('<x-laranail-otp::input name="c" theme="neon" />'))->toThrow(ViewException::class);
});

it('lets the form gate its submit button, show a status line and forward input props', function (): void {
    $html = Blade::render('<x-laranail-otp::form action="/v" gate live :input="[\'theme\' => \'keycap\']" />');

    expect($html)->toContain('data-otp-submit')
        ->and($html)->toContain('data-otp-gate')
        ->and($html)->toContain('otp-status')
        ->and($html)->toContain('data-otp-theme="keycap"');
});

it('styles every theme, the divider, the keycap drop and the dimmed disabled state', function (): void {
    $css = File::get(dirname(__DIR__, 2) . '/resources/assets/css/otp.css');

    foreach (["[data-otp-theme='joined']", "[data-otp-theme='keycap']", '.otp-separator', '[data-otp-fill]', '.otp-reveal', '.otp-status', 'otp-drop', ':disabled'] as $needle) {
        expect($css)->toContain($needle);
    }
});
