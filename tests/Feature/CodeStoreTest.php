<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Simtabi\Laranail\Otp\Services\OtpService;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;

/**
 * The code store behind the facade: per-call settings, separators, forget, legacy construction.
 */
it('binds the facade to a code store', function (): void {
    expect(app('laranail.otp'))->toBeInstanceOf(CodeStore::class)
        ->and(app('laranail.otp'))->toBeInstanceOf(OtpService::class);
});

it('reads settings on every call, not once at resolution', function (): void {
    $store = app('laranail.otp');

    config(['laranail.otp.length' => 6]);
    $first = $store->generate('ama@example.com');

    config(['laranail.otp.length' => 9]);
    $second = $store->generate('ama@example.com');

    expect($first->token)->toHaveLength(6)
        ->and($second->token)->toHaveLength(9)
        ->and($store->getOtpValidationRules())->toContain('min:9');
});

it('applies a changed attempt limit to a live store', function (): void {
    $store = app('laranail.otp');
    $store->generate('ama@example.com');

    config(['laranail.otp.max_attempts' => 1]);

    expect($store->validate('ama@example.com', 'wrong-guess'))->toBeFalse()
        ->and($store->validate('ama@example.com', 'wrong-guess'))->toBeFalse()
        ->and(OtpModel::query()->where('identifier', 'ama@example.com')->exists())->toBeFalse();
});

it('accepts a code typed with spaces or hyphens', function (string $separator): void {
    $otp = Otp::generate('ama@example.com');
    $typed = substr($otp->token, 0, 3) . $separator . substr($otp->token, 3);

    expect(Otp::validate('ama@example.com', $typed))->toBeTrue();
})->with([' ', '-', ' - ']);

it('keeps a separator that belongs to the configured alphabet', function (): void {
    config(['laranail.otp.characters' => 'AB-', 'laranail.otp.length' => 8]);

    $otp = Otp::generate('ama@example.com');

    expect(Otp::validate('ama@example.com', $otp->token))->toBeTrue();
});

it('forgets the code held for an identifier', function (): void {
    Otp::generate('ama@example.com');
    Otp::generate('kofi@example.com');

    Otp::forget('ama@example.com');

    expect(OtpModel::query()->where('identifier', 'ama@example.com')->exists())->toBeFalse()
        ->and(OtpModel::query()->where('identifier', 'kofi@example.com')->exists())->toBeTrue();
});

it('still builds the legacy service from five scalars', function (): void {
    $service = new OtpService(length: 4, validity: 5, characters: '01', maxAttempts: 2, key: 'k' . bin2hex(random_bytes(8)));

    $otp = $service->generate('ama@example.com');

    expect($otp->token)->toHaveLength(4)
        ->and($service->validate('ama@example.com', $otp->token))->toBeTrue()
        ->and($service->validate('ama@example.com', $otp->token))->toBeFalse();
});

it('hashes the same way through the legacy service and the configured store', function (): void {
    $key = (string) config('app.key');
    $legacy = new OtpService(length: 6, validity: 10, characters: '0123456789', maxAttempts: 5, key: $key);

    $otp = $legacy->generate('ama@example.com');

    expect(Otp::validate('ama@example.com', $otp->token))->toBeTrue();
});
