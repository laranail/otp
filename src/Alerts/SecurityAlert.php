<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Alerts;

use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The notification an owner receives. It states what changed and nothing secret.
 */
final class SecurityAlert extends Notification
{
    public function __construct(public readonly AlertKind $kind) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = app(Repository::class)->get('laranail.otp.alerts.channels', ['mail']);

        return array_values(array_filter((array) $channels, is_string(...)));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->kind->subject())
            ->line($this->kind->line())
            ->line('If this was not you, change your password and review your sign-in methods now.');
    }
}
