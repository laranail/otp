<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Recovery;

/**
 * What is kept of a recovery code. Both keep a keyed hash to look it up by.
 */
enum RecoveryStrategy: string
{
    /** Nothing readable is kept; the codes are shown once, when issued. */
    case Hashed = 'hashed';

    /** An encrypted copy is kept too, so the unused codes can be shown again. */
    case Reversible = 'reversible';
}
