<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Limits;

use RuntimeException;
use Illuminate\Http\Response;

/**
 * A limit refused the request. The wait is in seconds and travels as `Retry-After` when rendered.
 */
final class RateLimited extends RuntimeException
{
    public function __construct(public readonly LimitKind $kind, public readonly int $retryAfter)
    {
        parent::__construct('Too many attempts. Try again in ' . $retryAfter . ' seconds.', 429);
    }

    public function render(): Response
    {
        return new Response($this->getMessage(), 429, ['Retry-After' => (string) $this->retryAfter]);
    }
}
