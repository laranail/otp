<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Limits;

enum LimitKind: string
{
    /** A code was sent to this destination too recently. */
    case Cooldown = 'cooldown';

    /** Too many codes were sent to this destination in the window. */
    case Send = 'send';

    /** Too many wrong codes for this subject; further attempts are refused. */
    case Verify = 'verify';
}
