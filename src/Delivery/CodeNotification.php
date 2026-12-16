<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The mail a code travels in. Applications that want other wording register their own channel
 * over `NotificationChannel`, or publish and override the notification text.
 */
final class CodeNotification extends Notification
{
    public function __construct(public readonly Message $message) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = $this->message->expiresInMinutes;

        return (new MailMessage)
            ->subject('Your verification code')
            ->line('Your verification code is ' . $this->message->code . '.')
            ->line('It expires in ' . $minutes . ($minutes === 1 ? ' minute' : ' minutes') . '.')
            ->line('If you did not ask for it, you can ignore this message.');
    }
}
