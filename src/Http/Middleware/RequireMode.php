<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Simtabi\Laranail\Otp\Modes\ModeResolver;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Makes a route exist only while one of the listed modes is active, for example a development
 * inbox: `->middleware('laranail-otp-mode:dev')`. Otherwise the route answers 404.
 */
final readonly class RequireMode
{
    public function __construct(private ModeResolver $mode) {}

    public function handle(Request $request, Closure $next, string ...$modes): Response
    {
        if (! in_array($this->mode->mode()->value, $modes, true)) {
            throw new NotFoundHttpException;
        }

        return $next($request);
    }
}
