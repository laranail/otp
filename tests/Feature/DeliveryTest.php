<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;
use Illuminate\Support\Facades\Event;
use Simtabi\Laranail\Otp\Delivery\Mask;
use Simtabi\Laranail\Otp\Events\CodeSent;
use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Contracts\Channel;
use Illuminate\Support\Facades\Notification;
use Simtabi\Laranail\Otp\Delivery\Deliverer;
use Simtabi\Laranail\Otp\Delivery\LogChannel;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;
use Illuminate\Notifications\AnonymousNotifiable;
use Simtabi\Laranail\Otp\Delivery\ChannelRegistry;
use Simtabi\Laranail\Otp\Delivery\DeliveryFailure;
use Simtabi\Laranail\Otp\Delivery\CodeNotification;
use Simtabi\Laranail\Otp\Events\CodeDeliveryFailed;
use Simtabi\Laranail\Otp\Delivery\DeliveryException;
use Simtabi\Laranail\Otp\Delivery\NotificationChannel;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry as ChannelRegistryContract;

/**
 * Delivery: a registry of channels, one place that classifies failures and reports them.
 */
function message(string $destination = 'ama@example.com'): Message
{
    return new Message(destination: $destination, code: '493021', expiresInMinutes: 10, purpose: 'login', subject: 'user:7');
}

function deliverer(ChannelRegistry $registry): Deliverer
{
    return new Deliverer($registry, app('events'));
}

it('registers, finds and lists channels', function (): void {
    $registry = new ChannelRegistry;
    $channel = new ArrayChannel;
    $registry->register('array', $channel);

    expect($registry->has('array'))->toBeTrue()
        ->and($registry->has('sms'))->toBeFalse()
        ->and($registry->names())->toBe(['array'])
        ->and($registry->get('array'))->toBe($channel)
        ->and($registry->get('sms'))->toBeNull();
});

it('delivers through the named channel and reports it without the destination or the code', function (): void {
    Event::fake([CodeSent::class]);
    $registry = new ChannelRegistry;
    $registry->register('array', $array = new ArrayChannel);

    deliverer($registry)->deliver('array', message());

    Event::assertDispatched(CodeSent::class, function (CodeSent $event): bool {
        $payload = json_encode($event, JSON_THROW_ON_ERROR);

        return $event->channel === 'array' && $event->destinationHint === 'a***@example.com'
            && ! str_contains($payload, 'ama@example.com') && ! str_contains($payload, '493021');
    });
    expect($array->sent())->toHaveCount(1)->and($array->sent()[0]->code)->toBe('493021');
});

it('classifies a missing channel and a missing destination, and reports each', function (): void {
    Event::fake([CodeDeliveryFailed::class]);
    $registry = new ChannelRegistry;
    $registry->register('array', new ArrayChannel);
    $failures = [];

    foreach ([['sms', 'ama@example.com'], ['array', '']] as [$channel, $destination]) {
        try {
            deliverer($registry)->deliver($channel, message($destination));
        } catch (DeliveryException $e) {
            $failures[] = $e->failure;
        }
    }

    expect($failures)->toBe([DeliveryFailure::NoChannel, DeliveryFailure::NoDestination]);
    Event::assertDispatchedTimes(CodeDeliveryFailed::class, 2);
    Event::assertDispatched(CodeDeliveryFailed::class, fn (CodeDeliveryFailed $e): bool => $e->reason === 'no_channel' && $e->purpose === 'login');
});

it('turns a transport error into a classified failure that does not quote the destination', function (): void {
    Event::fake([CodeDeliveryFailed::class]);
    $registry = new ChannelRegistry;
    $registry->register('mail', new class implements Channel
    {
        public function send(Message $message): void
        {
            throw new RuntimeException('550 mailbox ama@example.com unavailable');
        }
    });

    try {
        deliverer($registry)->deliver('mail', message());
        $caught = null;
    } catch (DeliveryException $e) {
        $caught = $e;
    }

    expect($caught)->not->toBeNull()
        ->and($caught->failure)->toBe(DeliveryFailure::TransportFailed)
        ->and($caught->getMessage())->not->toContain('ama@example.com')
        ->and($caught->getPrevious()?->getMessage())->toContain('ama@example.com');
    Event::assertDispatched(CodeDeliveryFailed::class, fn (CodeDeliveryFailed $e): bool => $e->reason === 'transport_failed' && ! str_contains(json_encode($e, JSON_THROW_ON_ERROR), 'ama@example.com'));
});

it('keeps the classification a channel already chose', function (): void {
    $registry = new ChannelRegistry;
    $registry->register('x', new class implements Channel
    {
        public function send(Message $message): void
        {
            throw DeliveryException::because(DeliveryFailure::NoDestination);
        }
    });

    try {
        deliverer($registry)->deliver('x', message());
        $failure = null;
    } catch (DeliveryException $e) {
        $failure = $e->failure;
    }

    expect($failure)->toBe(DeliveryFailure::NoDestination);
});

it('sends an anonymous notification through the framework dispatcher', function (): void {
    Notification::fake();
    $channel = new NotificationChannel(app(Illuminate\Contracts\Notifications\Dispatcher::class), 'mail', static fn (Message $m): CodeNotification => new CodeNotification($m));

    $channel->send(message());

    Notification::assertSentOnDemand(CodeNotification::class, fn (CodeNotification $n, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'ama@example.com' && $channels === ['mail']);
});

it('words the mail with the code and its lifetime, and keeps the code out of debug output', function (): void {
    $mail = (new CodeNotification(message()))->toMail(new AnonymousNotifiable);
    $text = implode(' ', array_map('strval', $mail->introLines));

    expect($text)->toContain('493021')->toContain('10 minutes')
        ->and(print_r(message(), true))->not->toContain('493021');
});

it('ships a mail channel and no log channel by default', function (): void {
    $registry = app(ChannelRegistryContract::class);

    expect($registry->has('mail'))->toBeTrue()
        ->and($registry->has('log'))->toBeFalse()
        ->and(app(ChannelRegistryContract::class))->toBe($registry);
});

it('writes a development line for the log channel', function (): void {
    $log = Mockery::mock(LoggerInterface::class);
    $log->shouldReceive('info')->once()->withArgs(fn (string $line, array $context): bool => str_contains($line, '493021') && $context['destination'] === 'a***@example.com');

    (new LogChannel($log))->send(message());
});

it('masks emails and numbers', function (string $destination, string $hint): void {
    expect(Mask::destination($destination))->toBe($hint);
})->with([
    ['ama@example.com', 'a***@example.com'],
    ['+233201234567', '***4567'],
    ['1234', '***'],
    ['', '***'],
]);
