<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Apps;

use Simtabi\Laranail\Otp\Algorithms\Algorithm;

/**
 * The authenticator apps a secret can be enrolled for. Bound as a singleton so an application's
 * own registrations accumulate; `register()` adds an app or replaces a built-in of the same key.
 *
 * The built-in entries record the parameters each app is known to honour, as of December 2026.
 * They are defaults, not a promise: an app can change, so override one with `register()`.
 */
final class AuthenticatorApps
{
    /** @var array<string, AuthenticatorApp> */
    private array $apps = [];

    public static function withDefaults(): self
    {
        $registry = new self;
        $all = [Algorithm::Sha1, Algorithm::Sha256, Algorithm::Sha512];
        $note = 'Ignores the algorithm, digits and period in the setup code and always uses SHA-1, 6 digits and 30 seconds.';

        foreach ([['google-authenticator', 'Google Authenticator'], ['microsoft-authenticator', 'Microsoft Authenticator']] as [$key, $name]) {
            $registry->register(new AuthenticatorApp($key, $name, [Algorithm::Sha1], [6], [30], $note));
        }

        foreach ([
            ['1password', '1Password'],
            ['bitwarden', 'Bitwarden Authenticator'],
            ['aegis', 'Aegis Authenticator'],
            ['2fas', '2FAS Auth'],
            ['freeotp', 'FreeOTP'],
            ['proton-authenticator', 'Proton Authenticator'],
            ['apple-passwords', 'Apple Passwords'],
            ['generic', 'Any RFC 6238 authenticator'],
        ] as [$key, $name]) {
            $registry->register(new AuthenticatorApp($key, $name, $all, [6, 7, 8]));
        }

        return $registry;
    }

    public function register(AuthenticatorApp $app): void
    {
        $this->apps[$app->key] = $app;
    }

    public function has(string $key): bool
    {
        return isset($this->apps[$key]);
    }

    public function get(string $key): ?AuthenticatorApp
    {
        return $this->apps[$key] ?? null;
    }

    /**
     * @return list<AuthenticatorApp>
     */
    public function all(): array
    {
        return array_values($this->apps);
    }
}
