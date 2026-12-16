<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Simtabi\Laranail\Otp\Modes\Mode;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Symfony\Component\HttpFoundation\Response;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;

/**
 * Lets a developer or a browser test read the code that was captured instead of delivered.
 *
 * It labels every response in a sandbox with `X-Otp-Mode`, and in dev mode alone adds
 * `X-Otp-Code`. Demo mode never exposes a code: a demo's visitors are given the fixed code.
 */
final readonly class ExposeCode
{
    public function __construct(private ModeResolver $mode, private ArrayChannel $outbox) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $mode = $this->mode->mode();

        if ($mode === Mode::Off) {
            return $response;
        }

        $response->headers->set('X-Otp-Mode', $mode->value);

        $last = $mode === Mode::Dev ? ($this->outbox->sent()[count($this->outbox->sent()) - 1] ?? null) : null;

        if ($last !== null) {
            $response->headers->set('X-Otp-Code', $last->code);
        }

        return $response;
    }
}
