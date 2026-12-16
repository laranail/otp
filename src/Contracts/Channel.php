<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Contracts;

use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Delivery\DeliveryException;

/**
 * Delivers a code to one destination.
 *
 * Returns nothing and throws on failure. A boolean would leave the caller holding a code that was
 * never sent without knowing it; an adapter over a channel that reports failure as `false` is what
 * turns that into a `DeliveryException`.
 */
interface Channel
{
    /**
     * @throws DeliveryException
     */
    public function send(Message $message): void;
}
