<?php

declare(strict_types=1);

use Simtabi\Laranail\Otp\Facades\Otp;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Exceptions;

/**
 * A mail server that is down must not turn a used recovery code into a failed sign-in.
 */
if (! class_exists(UnreachableOwner::class)) {
    class UnreachableOwner extends Model
    {
        protected $table = 'unreachable_owners';

        protected $guarded = [];

        public function notify(object $notification): void
        {
            throw new RuntimeException('mail server unreachable');
        }
    }
}

it('reports a failed security alert instead of failing the action it reports', function (): void {
    Schema::create('unreachable_owners', function (Blueprint $table): void {
        $table->id();
        $table->timestamps();
    });
    $owner = UnreachableOwner::create();
    $codes = Otp::recovery()->issue($owner);
    config(['laranail.otp.alerts.enabled' => true]);
    Exceptions::fake();

    expect(Otp::recovery()->consume($owner, $codes[0]))->toBeTrue();

    Exceptions::assertReported(RuntimeException::class);
});
