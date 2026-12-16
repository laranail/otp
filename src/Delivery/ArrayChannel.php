<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Simtabi\Laranail\Otp\Contracts\Channel;

/**
 * Keeps what it is given in memory, for tests and demonstrations.
 */
final class ArrayChannel implements Channel
{
    /** @var list<Message> */
    private array $sent = [];

    public function send(Message $message): void
    {
        $this->sent[] = $message;
    }

    /**
     * @return list<Message>
     */
    public function sent(): array
    {
        return $this->sent;
    }
}
