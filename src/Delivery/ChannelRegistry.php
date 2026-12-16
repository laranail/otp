<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Delivery;

use Simtabi\Laranail\Otp\Contracts\Channel;
use Simtabi\Laranail\Otp\Contracts\ChannelRegistry as ChannelRegistryContract;

/**
 * The channels a code can go through. Bound as a singleton: registrations arrive from this
 * package's provider and from the application's, so a registry resolved afresh would be empty for whoever did not register it.
 */
final class ChannelRegistry implements ChannelRegistryContract
{
    /** @var array<string, Channel> */
    private array $channels = [];

    public function register(string $name, Channel $channel): void
    {
        $this->channels[$name] = $channel;
    }

    public function has(string $name): bool
    {
        return isset($this->channels[$name]);
    }

    public function names(): array
    {
        return array_keys($this->channels);
    }

    public function get(string $name): ?Channel
    {
        return $this->channels[$name] ?? null;
    }
}
