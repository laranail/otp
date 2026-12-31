<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Providers;

use Psr\Log\LoggerInterface;
use Illuminate\Cache\RateLimiter;
use Illuminate\Routing\UrlGenerator;
use Simtabi\Laranail\Otp\Support\Otp;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Demo\Mode\DemoMode;
use Simtabi\Laranail\Otp\Cleanup\Cleaner;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Simtabi\Laranail\Otp\Rules\OtpFormat;
use Illuminate\Notifications\Notification;
use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Links\MagicLinks;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Package\Tools\Package;
use Simtabi\Laranail\Otp\Delivery\Deliverer;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Delivery\LogChannel;
use Simtabi\Laranail\Otp\Events\SecretRemoved;
use Simtabi\Laranail\Otp\Alerts\SecurityAlerts;
use Simtabi\Laranail\Otp\Commands\PruneCommand;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Simtabi\Laranail\Otp\Secrets\SecretManager;
use Illuminate\Contracts\Foundation\Application;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApps;
use Simtabi\Laranail\Otp\Commands\DoctorCommand;
use Simtabi\Laranail\Otp\Events\SecretConfirmed;
use Simtabi\Laranail\Otp\Recovery\RecoveryCodes;
use Simtabi\Laranail\Otp\Events\RecoveryCodeUsed;
use Simtabi\Laranail\Otp\Replay\CacheReplayGuard;
use Simtabi\Laranail\Otp\Delivery\ChannelRegistry;
use Simtabi\Laranail\Otp\Codes\ConfiguredCodeStore;
use Simtabi\Laranail\Otp\Delivery\CodeNotification;
use Simtabi\Laranail\Otp\Http\Middleware\ExposeCode;
use Simtabi\Laranail\Otp\Http\Middleware\RequireMode;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;
use Simtabi\Laranail\Otp\Delivery\NotificationChannel;
use Simtabi\Laranail\Otp\Events\RecoveryCodesRegenerated;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Simtabi\Laranail\Package\Tools\Providers\PackageServiceProvider;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry as ChannelRegistryContract;

class OtpServiceProvider extends PackageServiceProvider
{
    /**
     * The container key the OtpService is bound under.
     */
    public const string BINDING = 'laranail.otp';

    /**
     * The bare key this package used to bind under, kept as a container alias of {@see BINDING}.
     *
     * @deprecated Resolve `laranail.otp` (or the Otp facade) instead. The `otp` alias
     *             may be removed in the next minor after 0.1.
     */
    public const string DEPRECATED_BINDING = 'otp';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(name: 'laranail/otp')
            ->hasConfigFile(configFileName: 'otp')
            ->hasTranslations()
            ->hasViews()
            ->publishDirectory(source: 'resources/assets', destination: public_path('vendor/laranail/otp'), suffix: 'assets')
            ->hasCommand(PruneCommand::class)
            ->hasCommand(DoctorCommand::class)
            ->registerRouteMiddleware('laranail-otp-expose', ExposeCode::class)
            ->registerRouteMiddleware('laranail-otp-mode', RequireMode::class)
            ->hasMigrations('create_otps_table', 'update_otps_table_add_attempts');

        // Read before the package config is merged, so only an application's own setting can turn it off.
        if (filter_var(config(key: 'laranail.otp.secrets.migrate', default: true), FILTER_VALIDATE_BOOLEAN)) {
            $package->hasMigration('create_otp_secrets_table');
        }

        if (filter_var(config(key: 'laranail.otp.recovery.migrate', default: true), FILTER_VALIDATE_BOOLEAN)) {
            $package->hasMigration('create_otp_recovery_codes_table');
        }

        $package->runsMigrations();
    }

    public function packageBooted(): void
    {
        $this->app->make(ValidationFactory::class)->extend(
            'otp_format',
            fn (string $attribute, mixed $value): bool => is_string($value) && $this->app->make(self::BINDING)->isWellFormed($value),
            __('laranail/otp::validation.invalid'),
        );

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            if (filter_var(config('laranail.otp.cleanup.schedule', false), FILTER_VALIDATE_BOOLEAN)) {
                $schedule->command('laranail::otp.prune')->daily();
            }
        });

        foreach ([RecoveryCodeUsed::class, RecoveryCodesRegenerated::class, SecretConfirmed::class, SecretRemoved::class] as $event) {
            $this->app->make(Dispatcher::class)->listen($event, [SecurityAlerts::class, 'handle']);
        }
    }

    public function packageRegistered(): void
    {
        $this->app->bind(abstract: OtpFormat::class, concrete: static fn (Application $app): OtpFormat => new OtpFormat($app->make(self::BINDING)));

        $this->app->bind(abstract: Cleaner::class, concrete: static fn (Application $app): Cleaner => new Cleaner($app->make(Repository::class)));

        $this->app->singleton(abstract: SecurityAlerts::class, concrete: static fn (Application $app): SecurityAlerts => new SecurityAlerts($app->make(Repository::class), $app->make(ModeResolver::class)));

        $this->app->singleton(abstract: ModeResolver::class, concrete: static fn (Application $app): ModeResolver => new ModeResolver(
            config: $app->make(Repository::class),
            environment: $app->environment(),
            demoModeActive: static fn (): bool => class_exists(DemoMode::class) && $app->bound(DemoMode::class) && $app->make(DemoMode::class)->isActive(),
        ));

        // What a sandbox captures instead of delivering. One instance, so a response can read what a request queued.
        $this->app->singleton(abstract: ArrayChannel::class);

        $this->app->singleton(abstract: self::BINDING, concrete: static fn (Application $app): CodeStore => new ConfiguredCodeStore(config: $app->make(Repository::class), mode: $app->make(ModeResolver::class)));

        $this->app->bind(abstract: ReplayGuard::class, concrete: static fn (Application $app): ReplayGuard => new CacheReplayGuard(cache: $app->make(CacheRepository::class)));

        $this->app->bind(abstract: SecretManager::class, concrete: static fn (Application $app): SecretManager => new SecretManager(guard: $app->make(ReplayGuard::class), events: $app->make(Dispatcher::class), limits: $app->make(Limits::class)));

        $this->app->bind(abstract: RecoveryCodes::class, concrete: static fn (Application $app): RecoveryCodes => new RecoveryCodes(config: $app->make(Repository::class), events: $app->make(Dispatcher::class), limits: $app->make(Limits::class)));

        $this->app->singleton(abstract: ChannelRegistryContract::class, concrete: static function (Application $app): ChannelRegistry {
            $registry = new ChannelRegistry;

            if (class_exists(Notification::class)) {
                $registry->register('mail', new NotificationChannel(
                    notifications: $app->make(NotificationDispatcher::class),
                    route: 'mail',
                    notification: static fn (Message $message): Notification => new CodeNotification($message),
                ));
            }

            if (filter_var($app->make(Repository::class)->get('laranail.otp.delivery.log', false), FILTER_VALIDATE_BOOLEAN)) {
                $registry->register('log', new LogChannel($app->make(LoggerInterface::class)));
            }

            return $registry;
        });
        $this->app->bind(abstract: MagicLinks::class, concrete: static fn (Application $app): MagicLinks => new MagicLinks($app->make(UrlGenerator::class), $app->make(Repository::class)));

        $this->app->singleton(abstract: AuthenticatorApps::class, concrete: static fn (): AuthenticatorApps => AuthenticatorApps::withDefaults());

        $this->app->bind(abstract: OtpContract::class, concrete: static fn (Application $app): OtpContract => new Otp(
            store: $app->make(self::BINDING),
            deliverer: $app->make(Deliverer::class),
            limits: $app->make(Limits::class),
            links: $app->make(MagicLinks::class),
            recovery: $app->make(RecoveryCodes::class),
            secrets: $app->make(SecretManager::class),
            apps: $app->make(AuthenticatorApps::class),
            events: $app->make(Dispatcher::class),
        ));

        $this->app->bind(abstract: Limits::class, concrete: static fn (Application $app): Limits => new Limits($app->make(RateLimiter::class), $app->make(Repository::class), $app->make(Dispatcher::class)));

        $this->app->bind(abstract: Deliverer::class, concrete: static fn (Application $app): Deliverer => new Deliverer($app->make(ChannelRegistryContract::class), $app->make(Dispatcher::class), $app->make(ModeResolver::class), $app->make(ArrayChannel::class)));

        // The bare `otp` key is a flat container name any sibling package or the host
        // application could also claim. Kept as an alias so existing app('otp') callers
        // still resolve the same instance.
        $this->app->alias(abstract: self::BINDING, alias: self::DEPRECATED_BINDING);
    }
}
