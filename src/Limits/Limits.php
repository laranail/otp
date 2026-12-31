<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Limits;

use InvalidArgumentException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Events\CodeRateLimited;

/**
 * Three limits, each keyed by a hash so no address or user id sits in the cache:
 * a resend cooldown and a send ceiling per destination, and a failed-verify lockout per subject.
 *
 * Settings come from `laranail.otp.limits.*` on every call; `0` turns one limit off and
 * `enabled` turns all of them off. The send limits and `reserveVerify()` decide on the atomic
 * count, so simultaneous requests cannot exceed them. `ensureCanVerify()` with `failedVerify()`,
 * for a caller that composes them itself, is two operations and only a ceiling.
 */
final readonly class Limits
{
    public function __construct(private RateLimiter $limiter, private Repository $config, private Dispatcher $events) {}

    /**
     * Call before sending a code. Throws when the cooldown or the send ceiling applies; otherwise records the send.
     *
     * @throws RateLimited
     */
    public function send(string $destination): void
    {
        if (! $this->enabled()) {
            return;
        }

        $key = $this->key('destination', $this->canonical($destination));
        $cooldown = $this->setting('cooldown', 60);
        $max = $this->setting('send_max', 5);
        $window = $this->setting('send_window', 3600);

        if ($cooldown > 0 && $this->limiter->tooManyAttempts($key . ':cooldown', 1)) {
            $this->refuse(LimitKind::Cooldown, $this->limiter->availableIn($key . ':cooldown'));
        }

        if ($max > 0 && $this->limiter->tooManyAttempts($key . ':send', $max)) {
            $this->refuse(LimitKind::Send, $this->limiter->availableIn($key . ':send'));
        }

        // The checks above can all pass for requests that arrive together; the atomic count cannot.
        if ($cooldown > 0 && $this->limiter->hit($key . ':cooldown', $cooldown) > 1) {
            $this->refuse(LimitKind::Cooldown, $this->limiter->availableIn($key . ':cooldown'));
        }

        if ($max > 0 && $this->limiter->hit($key . ':send', $window) > $max) {
            $this->refuse(LimitKind::Send, $this->limiter->availableIn($key . ':send'));
        }
    }

    /**
     * Call before checking a code. Throws while the subject is locked out.
     *
     * @throws RateLimited
     */
    public function ensureCanVerify(string $subject): void
    {
        $max = $this->setting('verify_max', 10);

        if (! $this->enabled() || $max === 0) {
            return;
        }

        $key = $this->key('subject', $subject) . ':verify';

        if ($this->limiter->tooManyAttempts($key, $max)) {
            $this->refuse(LimitKind::Verify, $this->limiter->availableIn($key));
        }
    }

    /**
     * Count an attempt before the code is compared, and refuse it when the subject has none left.
     *
     * The count comes from the atomic increment, so guesses that arrive together cannot exceed the limit.
     * Call `verified()` after a right code.
     *
     * @throws RateLimited
     */
    public function reserveVerify(string $subject): void
    {
        $this->ensureCanVerify($subject);

        $max = $this->setting('verify_max', 10);

        if (! $this->enabled() || $max === 0) {
            return;
        }

        $key = $this->key('subject', $subject) . ':verify';

        if ($this->limiter->hit($key, $this->setting('verify_window', 900)) > $max) {
            $this->refuse(LimitKind::Verify, $this->limiter->availableIn($key));
        }
    }

    /**
     * Count an attempt in its own scope before a check that answers with a bool. False once the
     * subject has none left, so the caller answers as it does for a wrong code. Call
     * `succeeded()` after a right one.
     */
    public function attempt(string $scope, string $subject): bool
    {
        $max = $this->setting('verify_max', 10);

        if (! $this->enabled() || $max === 0) {
            return true;
        }

        $key = $this->key($scope, $subject) . ':verify';

        if (! $this->limiter->tooManyAttempts($key, $max) && $this->limiter->hit($key, $this->setting('verify_window', 900)) <= $max) {
            return true;
        }

        $this->events->dispatch(new CodeRateLimited(LimitKind::Verify->value, $this->limiter->availableIn($key)));

        return false;
    }

    public function succeeded(string $scope, string $subject): void
    {
        if ($this->enabled()) {
            $this->limiter->clear($this->key($scope, $subject) . ':verify');
        }
    }

    public function failedVerify(string $subject): void
    {
        if ($this->enabled() && $this->setting('verify_max', 10) > 0) {
            $this->limiter->hit($this->key('subject', $subject) . ':verify', $this->setting('verify_window', 900));
        }
    }

    public function verified(string $subject): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->limiter->clear($this->key('subject', $subject) . ':verify');
    }

    private function refuse(LimitKind $kind, int $retryAfter): never
    {
        $this->events->dispatch(new CodeRateLimited($kind->value, $retryAfter));

        throw new RateLimited($kind, $retryAfter);
    }

    private function enabled(): bool
    {
        return filter_var($this->config->get('laranail.otp.limits.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function setting(string $name, int $default): int
    {
        $value = $this->config->integer('laranail.otp.limits.' . $name, $default);

        if ($value < 0) {
            throw new InvalidArgumentException(message: "Configuration value [laranail.otp.limits.{$name}] must not be negative, [{$value}] given.");
        }

        return $value;
    }

    /**
     * The destination as a gateway would read it: a phone number is its digits, anything else
     * is compared without case or surrounding space.
     */
    private function canonical(string $destination): string
    {
        $destination = mb_strtolower(trim($destination));

        if (preg_match('#^[+\d\s()./\-]*\d[+\d\s()./\-]*$#u', $destination) === 1) {
            return preg_replace('/\D+/u', '', $destination) ?? $destination;
        }

        return $destination;
    }

    private function key(string $scope, string $value): string
    {
        return 'laranail.otp.limits.' . $scope . '.' . hash_hmac('sha256', $value, $this->config->string('app.key'));
    }
}
