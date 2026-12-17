<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;

/**
 * Web assets live in resources/assets/<kind>/, and the published tag copies exactly that tree.
 */
function assetFiles(): array
{
    $root = dirname(__DIR__, 2) . '/resources/assets';
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        $files[] = substr($file->getPathname(), strlen($root) + 1);
    }

    sort($files);

    return $files;
}

it('keeps every browser asset in an assets kind folder', function (): void {
    $files = assetFiles();

    expect($files)->toHaveCount(3)
        ->and($files)->toBe(['css/otp.css', 'js/otp.alpine.js', 'js/otp.js']);
});

it('keeps no script or stylesheet anywhere else in resources', function (): void {
    $stray = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/resources', FilesystemIterator::SKIP_DOTS)) as $file) {
        if (in_array($file->getExtension(), ['js', 'css', 'mjs'], true) && ! str_contains($file->getPathname(), '/resources/assets/')) {
            $stray[] = $file->getPathname();
        }
    }

    expect($stray)->toBe([]);
});

it('publishes the assets tree under the vendor tag', function (): void {
    $groups = ServiceProvider::publishableGroups();

    expect($groups)->toContain('laranail::otp-assets');

    $paths = ServiceProvider::pathsToPublish(null, 'laranail::otp-assets');

    expect($paths)->not->toBeEmpty()
        ->and(array_keys($paths)[0])->toEndWith('/resources/assets')
        ->and(array_values($paths)[0])->toEndWith('public/vendor/laranail/otp');
});
