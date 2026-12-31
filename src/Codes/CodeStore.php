<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Codes;

use Closure;
use RuntimeException;
use SensitiveParameter;
use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Models\Otp;

/**
 * Stored one-time codes: issued as a keyed hash, consumed by one conditional delete, limited by
 * attempts. Logic moved verbatim from `OtpService`, which now extends this class.
 *
 * Settings come from a closure called once per operation, so the store never captures them.
 */
class CodeStore
{
    /**
     * @param Closure(): Settings $settings
     * @param class-string<Otp> $model the model the codes are kept in; a subclass lets a host keep them in a table of its own
     */
    public function __construct(private readonly Closure $settings, private readonly string $model = Otp::class) {}

    /**
     * Issue a new code for the identifier, cancelling any code it already holds.
     *
     * The database keeps only a keyed hash. The returned model carries the plain code in
     * `token` so it can be sent to the user; a model read back from the database does not.
     */
    public function generate(string $identifier): Otp
    {
        $settings = ($this->settings)();
        $token = $this->createRandomToken(settings: $settings);

        $this->model::query()->where(column: 'identifier', operator: '=', value: $identifier)->delete();

        $otp = $this->model::create(attributes: [
            'identifier' => $identifier,
            'token'      => $this->hash(settings: $settings, identifier: $identifier, token: $token),
            'expires_at' => Carbon::now()->addMinutes(value: $settings->validity),
        ]);

        // A second request can delete before this one inserts and insert after it. Each removes
        // whatever is older than its own row, so only the newest code is left.
        $this->model::query()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: $otp->getKeyName(), operator: '<', value: $otp->getKey())
            ->delete();

        $otp->setRawAttributes(attributes: ['token' => $token] + $otp->getAttributes(), sync: true);

        return $otp;
    }

    /**
     * Consume the code if it is right, active and under the attempt limit.
     *
     * Every call first reserves an attempt with a bounded increment, so concurrent guesses
     * cannot compare more codes than the limit allows. The right code is then consumed by one
     * conditional delete, so two requests with the same code cannot both succeed. A code whose
     * attempts reach the limit is deleted. Spaces and hyphens a user typed between groups
     * ("123 456") are not part of the code unless the alphabet itself contains them.
     */
    public function validate(string $identifier, #[SensitiveParameter] string $token): bool
    {
        $settings = ($this->settings)();

        $reserved = $this->model::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'attempts', operator: '<', value: $settings->maxAttempts)
            ->increment(column: 'attempts');

        if ($reserved === 0) {
            $this->decoy(identifier: $identifier, settings: $settings, token: $token);
            $this->deleteExhausted(identifier: $identifier, settings: $settings);

            return false;
        }

        $consumed = $this->model::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'token', operator: '=', value: $this->hash(settings: $settings, identifier: $identifier, token: $this->normalise(settings: $settings, token: $token)))
            ->where(column: 'attempts', operator: '<=', value: $settings->maxAttempts)
            ->delete();

        if ($consumed > 0) {
            return true;
        }

        $this->deleteExhausted(identifier: $identifier, settings: $settings);

        return false;
    }

    /**
     * Cancel the code held for the identifier, for example when the flow it belonged to ends.
     */
    public function forget(string $identifier): void
    {
        $this->model::query()->where(column: 'identifier', operator: '=', value: $identifier)->delete();
    }

    /**
     * @return list<string>
     */
    public function getOtpValidationRules(): array
    {
        $length = ($this->settings)()->length;

        return [
            'required',
            'string',
            'min:' . $length,
            'max:' . $length,
        ];
    }

    /**
     * Read a typed code the way the alphabet is meant to be read: without the separators people add,
     * in upper case where the alphabet has no lower case, and with Crockford's look-alikes resolved.
     */
    /**
     * Whether the token has the right length and characters once read the way `validate()` reads it.
     * Shape only: it says nothing about whether such a code exists.
     */
    public function isWellFormed(#[SensitiveParameter] string $token): bool
    {
        $settings = ($this->settings)();
        $normalised = $this->normalise(settings: $settings, token: $token);

        return mb_strlen($normalised) === $settings->length
            && preg_match('/^[' . preg_quote($settings->characters, '/') . ']+$/u', $normalised) === 1;
    }

    private function deleteExhausted(string $identifier, Settings $settings): void
    {
        $this->model::query()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'attempts', operator: '>=', value: $settings->maxAttempts)
            ->delete();
    }

    private function normalise(Settings $settings, #[SensitiveParameter] string $token): string
    {
        $strip = (str_contains($settings->characters, '-') ? '' : '\-')
            . (preg_match('/\s/u', $settings->characters) === 1 ? '' : '\s');

        if ($strip !== '') {
            $token = preg_replace('/[' . $strip . ']+/u', '', $token) ?? $token;
        }

        if ($settings->characters === Alphabet::Crockford->characters()) {
            return strtr(strtoupper($token), ['O' => '0', 'I' => '1', 'L' => '1']);
        }

        if (preg_match('/[a-z]/', $settings->characters) !== 1 && preg_match('/[A-Z]/', $settings->characters) === 1) {
            return strtoupper($token);
        }

        return $token;
    }

    /**
     * Do the work a real comparison would, against a query that can match nothing, so an identifier
     * that holds no code takes as many queries as a wrong guess and the response does not say which it was.
     */
    private function decoy(string $identifier, Settings $settings, #[SensitiveParameter] string $token): void
    {
        $this->model::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'token', operator: '=', value: $this->hash(settings: $settings, identifier: $identifier, token: $this->normalise(settings: $settings, token: $token)))
            ->whereRaw(sql: '0 = 1')
            ->delete();
    }

    private function hash(Settings $settings, string $identifier, #[SensitiveParameter] string $token): string
    {
        if ($settings->key === '') {
            throw new RuntimeException(message: 'The application key [app.key] is not set; one-time codes cannot be stored safely.');
        }

        return hash_hmac(algo: 'sha256', data: $identifier . "\0" . $token, key: $settings->key);
    }

    private function createRandomToken(Settings $settings): string
    {
        $characters = mb_str_split(string: $settings->characters);
        $last = count(value: $characters) - 1;
        $token = '';

        for ($i = 0; $i < $settings->length; $i++) {
            $token .= $characters[random_int(min: 0, max: $last)];
        }

        return $token;
    }
}
