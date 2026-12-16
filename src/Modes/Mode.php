<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Modes;

/**
 * How the package behaves around real delivery.
 */
enum Mode: string
{
    /** Normal operation: codes are delivered and only the real code is accepted. */
    case Off = 'off';

    /** Development: nothing is delivered, and the last code may be read from a response header. */
    case Dev = 'dev';

    /** Demonstration: nothing is delivered, and a published fixed code is accepted. */
    case Demo = 'demo';
}
