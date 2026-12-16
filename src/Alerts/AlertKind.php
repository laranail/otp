<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Alerts;

/**
 * The account changes an owner is told about.
 */
enum AlertKind: string
{
    case RecoveryCodeUsed = 'recovery_code_used';
    case RecoveryCodesRegenerated = 'recovery_codes_regenerated';
    case AuthenticatorAdded = 'authenticator_added';
    case AuthenticatorRemoved = 'authenticator_removed';

    public function subject(): string
    {
        return match ($this) {
            self::RecoveryCodeUsed         => 'A recovery code was used on your account',
            self::RecoveryCodesRegenerated => 'Your recovery codes were replaced',
            self::AuthenticatorAdded       => 'An authenticator app was added to your account',
            self::AuthenticatorRemoved     => 'An authenticator app was removed from your account',
        };
    }

    public function line(): string
    {
        return match ($this) {
            self::RecoveryCodeUsed         => 'One of your recovery codes was just used to sign in. Each code works once.',
            self::RecoveryCodesRegenerated => 'A new set of recovery codes was issued and the earlier codes no longer work.',
            self::AuthenticatorAdded       => 'An authenticator app can now be used to sign in to your account.',
            self::AuthenticatorRemoved     => 'An authenticator app can no longer be used to sign in to your account.',
        };
    }
}
