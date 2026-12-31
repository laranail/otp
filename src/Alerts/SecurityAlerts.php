<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Alerts;

use Throwable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Config\Repository;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Events\SecretRemoved;
use Simtabi\Laranail\Otp\Events\SecretConfirmed;
use Simtabi\Laranail\Otp\Events\RecoveryCodeUsed;
use Illuminate\Database\Eloquent\Relations\Relation;
use Simtabi\Laranail\Otp\Events\RecoveryCodesRegenerated;

/**
 * Listens for the events that change how an owner can sign in and notifies that owner.
 *
 * Off unless `laranail.otp.alerts.enabled` is on, read on every event, and silent in a sandbox so a
 * demonstration never emails anyone. An owner that cannot be found or cannot be notified is skipped:
 * an alert failing must never fail the action it reports.
 */
final readonly class SecurityAlerts
{
    public function __construct(private Repository $config, private ModeResolver $mode) {}

    public function handle(RecoveryCodeUsed|RecoveryCodesRegenerated|SecretConfirmed|SecretRemoved $event): void
    {
        if (! filter_var($this->config->get('laranail.otp.alerts.enabled', false), FILTER_VALIDATE_BOOLEAN) || $this->mode->isSandbox()) {
            return;
        }

        try {
            $owner = $this->owner($event->ownerType, $event->ownerId);

            if ($owner === null || ! method_exists($owner, 'notify')) {
                return;
            }

            $owner->notify(new SecurityAlert(match (true) {
                $event instanceof RecoveryCodeUsed         => AlertKind::RecoveryCodeUsed,
                $event instanceof RecoveryCodesRegenerated => AlertKind::RecoveryCodesRegenerated,
                $event instanceof SecretConfirmed          => AlertKind::AuthenticatorAdded,
                default                                    => AlertKind::AuthenticatorRemoved,
            }));
        } catch (Throwable $exception) {
            // The action has already happened; an unreachable mail server must not undo or fail it.
            report($exception);
        }
    }

    private function owner(string $type, string $id): ?Model
    {
        $class = Relation::getMorphedModel($type) ?? $type;

        if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            return null;
        }

        return $class::query()->find($id);
    }
}
