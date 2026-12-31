<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Replay;

use Illuminate\Contracts\Cache\Repository;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;

/**
 * A replay guard on the framework cache. `add()` stores only when the key is absent and is atomic on
 * the stores Laravel ships, so it needs no separate lock.
 *
 * The subject is hashed into the key, so the cache holds no identifier. Use a store that every
 * application server shares, or a code can be replayed against another server.
 */
final readonly class CacheReplayGuard implements ReplayGuard
{
    /**
     * @param int $ttl the least number of seconds a claim is kept; `TotpVerifier` asks for longer when the window reaches further
     */
    public function __construct(private Repository $cache, private int $ttl = 150) {}

    /**
     * The same guard, keeping a claim for at least `$seconds`.
     */
    public function lasting(int $seconds): self
    {
        return new self($this->cache, max($this->ttl, $seconds));
    }

    public function claim(string $subject, int $step): bool
    {
        return $this->cache->add('laranail.otp.replay.' . hash('sha256', $subject) . '.' . $step, true, $this->ttl);
    }
}
