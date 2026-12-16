<?php

declare(strict_types=1);

$workflows = static fn (): array => glob(dirname(__DIR__, 2) . '/.github/workflows/*.yml') ?: [];

it('inspects the workflow files', function () use ($workflows): void {
    expect(count($workflows()))->toBeGreaterThanOrEqual(3);
});

it('runs on pull requests and never on a branch push', function () use ($workflows): void {
    foreach ($workflows() as $file) {
        $text = (string) file_get_contents($file);

        expect($text)->toContain('pull_request:')
            ->and($text)->not->toMatch('/^\s*push:/m');
    }
});

it('bounds every job it runs itself with a timeout', function () use ($workflows): void {
    $own = 0;

    foreach ($workflows() as $file) {
        $text = (string) file_get_contents($file);
        $jobs = preg_match_all('/^    runs-on:/m', $text);
        $own += $jobs;

        // A caller of the shared workflow has no runs-on; its timeouts live there.
        expect(preg_match_all('/^    timeout-minutes:/m', $text))->toBe($jobs);
    }

    expect($own)->toBeGreaterThanOrEqual(2);
});

it('runs the browser module tests in CI', function () use ($workflows): void {
    $all = implode("\n", array_map(static fn (string $f): string => (string) file_get_contents($f), $workflows()));

    expect($all)->toContain('run: npm test');
});
