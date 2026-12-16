<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Psr\Log\LoggerInterface;
use Simtabi\Laranail\Otp\Contracts\Channel;

/**
 * Writes the code to the log, for development. It is not registered unless
 * `laranail.otp.delivery.log` is on, because a code in a log is a code anyone with the log can use.
 */
final readonly class LogChannel implements Channel
{
    public function __construct(private LoggerInterface $log) {}

    public function send(Message $message): void
    {
        $this->log->info(
            'One-time code ' . $message->code . ' for ' . Mask::destination($message->destination) . ' (development log channel).',
            ['destination' => Mask::destination($message->destination), 'purpose' => $message->purpose],
        );
    }
}
