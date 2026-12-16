<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Throwable;
use Simtabi\Laranail\Otp\Events\CodeSent;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry;
use Simtabi\Laranail\Otp\Events\CodeDeliveryFailed;

/**
 * Sends a message through a named channel (or, in a sandbox, into the outbox), classifies what goes wrong and reports both outcomes
 * with events that carry a hint of the destination and never the code.
 */
final readonly class Deliverer
{
    public function __construct(
        private ChannelRegistry $channels,
        private Dispatcher $events,
        private ?ModeResolver $mode = null,
        private ?ArrayChannel $outbox = null,
    ) {}

    /**
     * @throws DeliveryException
     */
    public function deliver(string $channel, Message $message): void
    {
        if ($message->destination === '') {
            $this->fail($channel, $message, DeliveryException::because(DeliveryFailure::NoDestination));
        }

        $registered = $this->channels->get($channel);

        if ($registered === null) {
            $this->fail($channel, $message, DeliveryException::because(DeliveryFailure::NoChannel));
        }

        try {
            ($this->mode?->isSandbox() === true && $this->outbox !== null ? $this->outbox : $registered)->send($message);
        } catch (DeliveryException $exception) {
            $this->fail($channel, $message, $exception);
        } catch (Throwable $exception) {
            $this->fail($channel, $message, DeliveryException::because(DeliveryFailure::TransportFailed, $exception));
        }

        $this->events->dispatch(new CodeSent($channel, $message->purpose, Mask::destination($message->destination), $message->subject));
    }

    private function fail(string $channel, Message $message, DeliveryException $exception): never
    {
        $this->events->dispatch(new CodeDeliveryFailed($channel, $message->purpose, $message->subject, $exception->failure->value));

        throw $exception;
    }
}
