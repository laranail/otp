<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Facades;

use Illuminate\Cache\RateLimiter;
use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Facade;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Testing\OtpFake;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Illuminate\Contracts\Foundation\Application;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;

/**
 * @mixin OtpContract
 */
class Otp extends Facade
{
    /**
     * Capture delivery and switch limits off for the rest of the test. Codes are still stored and
     * checked by the real store, so read one back with `lastCode()` and verify it.
     */
    public static function fake(): OtpFake
    {
        /** @var Application $app */
        $app = static::getFacadeApplication();
        $environment = $app->environment();
        $outbox = new ArrayChannel;

        $app->instance(ArrayChannel::class, $outbox);
        $app->instance(ModeResolver::class, new ModeResolver(
            new Repository(['laranail' => ['otp' => ['mode' => ['driver' => 'dev', 'environments' => [$environment]]]]]),
            $environment,
            static fn (): bool => false,
        ));
        $app->instance(Limits::class, new Limits(
            $app->make(RateLimiter::class),
            new Repository(['laranail' => ['otp' => ['limits' => ['enabled' => false]]]]),
            $app->make('events'),
        ));
        $app->forgetInstance(OtpContract::class);
        static::clearResolvedInstance(OtpContract::class);

        return new OtpFake($outbox);
    }

    protected static function getFacadeAccessor(): string
    {
        return OtpContract::class;
    }
}
