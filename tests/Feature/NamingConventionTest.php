<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

/**
 * Every name this package registers into a framework-owned registry.
 *
 * These registries are flat maps keyed by the name, so a second package claiming the same key does
 * not collide loudly -- it **silently replaces** the first, and the damage surfaces somewhere else
 * as a missing config value or the wrong file published. A slug like `otp` is a plausible
 * collision with a sibling package, a third-party one, or the consuming application's own.
 *
 * ## Why these read the registry rather than the provider
 *
 * Grepping the provider proves how the registration was *written*, not what the framework ended up
 * *holding*. `hasConfigFile('otp')` passes an **id**, not a key -- the base class combines it with
 * `->name()` to produce the real one -- so a guard that grepped for `laranail.otp` there would
 * find nothing while the framework held it correctly, and would break the day package-tools changed
 * how it derives them. Asking the live map survives both.
 *
 * This package shipped as `simtabi/laranail-otp`, which made the base class register
 * `simtabi.laranail-otp.*` while every read in the source said `otp.*`. The two never met.
 */
it('registers its config under vendor and slug, never a bare one', function (): void {
    expect(Config::get('laranail.otp'))->toBeArray()
        ->and(Config::get('otp'))->toBeNull()
        ->and(Config::get('simtabi'))->toBeNull();
});

it('publishes under a vendor-scoped tag', function (): void {
    // publishableGroups() already returns the keys; wrapping it in array_keys() again
    // yields 0,1,2... and quietly asserts nothing.
    expect(ServiceProvider::publishableGroups())
        ->toContain('laranail::otp-config')
        ->not->toContain('otp-config');
});
