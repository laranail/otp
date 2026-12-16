<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

/**
 * Why a code was not delivered: a closed set, because the value travels on `CodeDeliveryFailed`,
 * which an application may log, and a transport's own error text can quote the address it failed to reach.
 */
enum DeliveryFailure: string
{
    /** No channel is registered under the name, so nothing could have been sent. */
    case NoChannel = 'no_channel';

    /** The message has no destination. */
    case NoDestination = 'no_destination';

    /** A channel was registered and its transport refused the message. */
    case TransportFailed = 'transport_failed';

    public function message(): string
    {
        return match ($this) {
            self::NoChannel       => 'No delivery channel is registered for that method.',
            self::NoDestination   => 'There is nowhere to send the code.',
            self::TransportFailed => 'The code could not be delivered.',
        };
    }
}
