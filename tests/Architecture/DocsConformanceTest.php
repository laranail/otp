<?php

declare(strict_types=1);

use Simtabi\Laranail\Package\Tools\Testing\AssertsDocsConformance;

uses(AssertsDocsConformance::class);

it('conforms to the docs standard', function (): void {
    $this->assertDocsConformToStandard(dirname(__DIR__, 2), minimumPages: 20);
    expect(true)->toBeTrue();
});

it('documents every configuration key it ships', function (): void {
    $config = require dirname(__DIR__, 2) . '/config/otp.php';
    $doc = (string) file_get_contents(dirname(__DIR__, 2) . '/docs/configuration.md');

    $keys = [];

    foreach ($config as $key => $value) {
        if (is_array($value)) {
            foreach (array_keys($value) as $inner) {
                $keys[] = "{$key}.{$inner}";
            }

            continue;
        }

        $keys[] = (string) $key;
    }

    expect(count($keys))->toBeGreaterThan(25);

    $missing = array_values(array_filter($keys, static fn (string $key): bool => ! str_contains($doc, "laranail.otp.{$key}")));

    expect($missing)->toBe([]);
});

it('mentions every environment variable the config reads', function (): void {
    $source = (string) file_get_contents(dirname(__DIR__, 2) . '/config/otp.php');
    preg_match_all("/env\(key: '(OTP_[A-Z_]+)'/", $source, $m);

    $docs = '';

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/docs', FilesystemIterator::SKIP_DOTS)) as $file) {
        $docs .= (string) file_get_contents($file->getPathname());
    }

    $docs .= (string) file_get_contents(dirname(__DIR__, 2) . '/README.md');

    expect(count($m[1]))->toBeGreaterThan(25);

    $missing = array_values(array_filter($m[1], static fn (string $name): bool => ! str_contains($docs, $name)));

    expect($missing)->toBe([]);
});

it('names only publish tags the package registers', function (): void {
    $docs = '';

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/docs', FilesystemIterator::SKIP_DOTS)) as $file) {
        $docs .= (string) file_get_contents($file->getPathname());
    }

    preg_match_all('/laranail::otp-[a-z]+/', $docs, $m);
    $named = array_values(array_unique($m[0]));

    expect(count($named))->toBeGreaterThanOrEqual(3);

    $missing = array_values(array_diff($named, Illuminate\Support\ServiceProvider::publishableGroups()));

    expect($missing)->toBe([]);
});
