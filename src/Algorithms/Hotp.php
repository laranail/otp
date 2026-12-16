<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Algorithms;

use SensitiveParameter;
use InvalidArgumentException;

/**
 * Counter-based one-time passwords, RFC 4226.
 */
final readonly class Hotp
{
    public const int MIN_KEY_BYTES = 16;

    public function __construct(
        public Algorithm $algorithm = Algorithm::Sha1,
        public int $digits = 6,
    ) {
        if ($this->digits < 6 || $this->digits > 8) {
            throw new InvalidArgumentException(message: 'A one-time password has 6 to 8 digits.');
        }
    }

    /**
     * Drop the spaces and hyphens people type between groups.
     */
    public static function normalise(#[SensitiveParameter] string $code): string
    {
        return preg_replace('/[\s\-]+/', '', $code) ?? $code;
    }

    /**
     * Find the counter from two consecutive codes, for a device that drifted past the look-ahead (RFC 4226 section 7.4).
     *
     * Returns the counter to store next (the second code's counter plus one), or null. The two codes
     * must be consecutive, so one guessed code cannot move the counter.
     */
    public function resync(#[SensitiveParameter] string $key, #[SensitiveParameter] string $first, #[SensitiveParameter] string $second, int $counter, int $window): ?int
    {
        $first = self::normalise(code: $first);
        $second = self::normalise(code: $second);

        if (strlen($first) !== $this->digits || strlen($second) !== $this->digits || ! ctype_digit($first . $second)) {
            return null;
        }

        $next = null;

        for ($candidate = $counter; $candidate <= $counter + max(0, $window); $candidate++) {
            $both = hash_equals($this->generate($key, $candidate), $first) & hash_equals($this->generate($key, $candidate + 1), $second);

            if ($both === 1 && $next === null) {
                $next = $candidate + 2;
            }
        }

        return $next;
    }

    public function generate(#[SensitiveParameter] string $key, int $counter): string
    {
        if (strlen($key) < self::MIN_KEY_BYTES) {
            throw new InvalidArgumentException(message: 'The key must be at least ' . self::MIN_KEY_BYTES . ' bytes (RFC 4226 section 4).');
        }

        if ($counter < 0) {
            throw new InvalidArgumentException(message: 'The counter must not be negative.');
        }

        $hash = hash_hmac(algo: $this->algorithm->value, data: pack('J', $counter), key: $key, binary: true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % (10 ** $this->digits)), $this->digits, '0', STR_PAD_LEFT);
    }

    /**
     * The counter the code matches at or after `$counter`, or null. Store the returned value plus one.
     *
     * Every candidate is compared, so the time taken does not say which one matched.
     */
    public function verify(#[SensitiveParameter] string $key, #[SensitiveParameter] string $code, int $counter, int $lookAhead = 0): ?int
    {
        $code = self::normalise(code: $code);

        if (strlen($code) !== $this->digits || ! ctype_digit($code)) {
            return null;
        }

        $matched = null;

        for ($candidate = $counter; $candidate <= $counter + max(0, $lookAhead); $candidate++) {
            if (hash_equals($this->generate($key, $candidate), $code) && $matched === null) {
                $matched = $candidate;
            }
        }

        return $matched;
    }
}
