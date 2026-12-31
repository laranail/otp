<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

/**
 * `<x-laranail-otp::form :input="[...]">` forwards an array to the field, so its values are escaped like any attribute.
 */
it('escapes the values forwarded to the field through the input array', function (string $engine): void {
    config(['laranail.otp.ui.engine' => $engine]);
    $payload = '"><script>alert(1)</script>';

    $html = Blade::render('<x-laranail-otp::form action="/verify" :input="$input" />', [
        'input' => ['placeholder' => $payload, 'data-note' => $payload],
    ]);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('data-note="&quot;&gt;&lt;script&gt;');
})->with(['vanilla', 'alpine']);

it('does not escape a forwarded prop twice', function (): void {
    $html = Blade::render('<x-laranail-otp::form action="/verify" :input="$input" />', [
        'input' => ['hint' => 'Ama & Kofi'],
    ]);

    expect($html)->toContain('Ama &amp; Kofi')->not->toContain('&amp;amp;');
});
