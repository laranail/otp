<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

/**
 * The accent lands in a style attribute, where `url()` makes the browser fetch an address.
 */
it('refuses an accent that loads something', function (string $component, string $accent): void {
    expect(fn () => Blade::render("<x-laranail-otp::{$component} name=\"code\" :accent=\"\$accent\" />", ['accent' => $accent]))
        ->toThrow(Exception::class, 'not a CSS colour');
})->with(['input', 'input.alpine'])->with(['url(//example.test/pixel)', 'URL(//example.test/p)', 'image-set(//example.test/p)', 'var(--a, url(//example.test/p))']);

it('accepts the ways a colour is written', function (string $accent): void {
    $html = Blade::render('<x-laranail-otp::input name="code" :accent="$accent" />', ['accent' => $accent]);

    expect($html)->toContain('--otp-accent:');
})->with(['#7c3aed', 'rebeccapurple', 'rgb(1 2 3 / 50%)', 'oklch(60% 0.2 300)', 'var(--brand)', 'color-mix(in srgb, red 40%, blue)']);
