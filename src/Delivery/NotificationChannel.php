<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Closure;
use Illuminate\Notifications\Notification;
use Simtabi\Laranail\Otp\Contracts\Channel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Contracts\Notifications\Dispatcher;

/**
 * Delivers through any Laravel notification channel (mail, Vonage, Slack, or a package's own),
 * routed on demand so the destination need not belong to a notifiable model.
 */
final readonly class NotificationChannel implements Channel
{
    /**
     * @param string $route the notification channel's route name, such as `mail` or `vonage`
     * @param Closure(Message): Notification $notification builds the notification for a message
     */
    public function __construct(private Dispatcher $notifications, private string $route, private Closure $notification) {}

    public function send(Message $message): void
    {
        $this->notifications->send(
            (new AnonymousNotifiable)->route($this->route, $message->destination),
            ($this->notification)($message),
        );
    }
}
