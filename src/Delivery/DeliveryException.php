<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Throwable;
use RuntimeException;

/**
 * A channel could not deliver a code. The reason is the closed enum; the transport's own exception
 * is kept as the previous one, for a log, and never read for the reason.
 */
final class DeliveryException extends RuntimeException
{
    private function __construct(public readonly DeliveryFailure $failure, ?Throwable $previous)
    {
        parent::__construct($failure->message(), previous: $previous);
    }

    public static function because(DeliveryFailure $failure, ?Throwable $previous = null): self
    {
        return new self($failure, $previous);
    }
}
