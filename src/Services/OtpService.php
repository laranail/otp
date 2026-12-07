<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Services;

use RuntimeException;
use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Support\Carbon;
use Simtabi\Laranail\Otp\Models\Otp;

class OtpService
{
    /**
     * @param int $maxAttempts wrong codes an identifier may submit before its active code is deleted
     * @param string $key the application key; codes are stored as an HMAC keyed with it
     */
    public function __construct(
        private int $length,
        private int $validity,
        private string $characters,
        private int $maxAttempts = 5,
        #[SensitiveParameter]
        private string $key = '',
    ) {
        if ($this->characters === '') {
            throw new InvalidArgumentException(message: 'Configuration value [laranail.otp.characters] must not be empty.');
        }
    }

    /**
     * Issue a new code for the identifier, cancelling any code it already holds.
     *
     * The database keeps only a keyed hash. The returned model carries the plain code in
     * `token` so it can be sent to the user; a model read back from the database does not.
     */
    public function generate(string $identifier): Otp
    {
        $token = $this->createRandomToken();

        Otp::query()->where(column: 'identifier', operator: '=', value: $identifier)->delete();

        $otp = Otp::create(attributes: [
            'identifier' => $identifier,
            'token'      => $this->hash(identifier: $identifier, token: $token),
            'expires_at' => Carbon::now()->addMinutes(value: $this->validity),
        ]);

        $otp->setRawAttributes(attributes: ['token' => $token] + $otp->getAttributes(), sync: true);

        return $otp;
    }

    /**
     * Consume the code if it is right, active and under the attempt limit.
     *
     * Every call first reserves an attempt with a bounded increment, so concurrent guesses
     * cannot compare more codes than the limit allows. The right code is then consumed by one
     * conditional delete, so two requests with the same code cannot both succeed. A code whose
     * attempts reach the limit is deleted.
     */
    public function validate(string $identifier, #[SensitiveParameter] string $token): bool
    {
        $reserved = Otp::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'attempts', operator: '<', value: $this->maxAttempts)
            ->increment(column: 'attempts');

        if ($reserved === 0) {
            $this->deleteExhausted(identifier: $identifier);

            return false;
        }

        $consumed = Otp::query()
            ->active()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'token', operator: '=', value: $this->hash(identifier: $identifier, token: $token))
            ->where(column: 'attempts', operator: '<=', value: $this->maxAttempts)
            ->delete();

        if ($consumed > 0) {
            return true;
        }

        $this->deleteExhausted(identifier: $identifier);

        return false;
    }

    /**
     * @return list<string>
     */
    public function getOtpValidationRules(): array
    {
        return [
            'required',
            'string',
            'min:' . $this->length,
            'max:' . $this->length,
        ];
    }

    private function deleteExhausted(string $identifier): void
    {
        Otp::query()
            ->where(column: 'identifier', operator: '=', value: $identifier)
            ->where(column: 'attempts', operator: '>=', value: $this->maxAttempts)
            ->delete();
    }

    private function hash(string $identifier, #[SensitiveParameter] string $token): string
    {
        if ($this->key === '') {
            throw new RuntimeException(message: 'The application key [app.key] is not set; one-time codes cannot be stored safely.');
        }

        return hash_hmac(algo: 'sha256', data: $identifier . "\0" . $token, key: $this->key);
    }

    private function createRandomToken(): string
    {
        $characters = mb_str_split(string: $this->characters);
        $last = count(value: $characters) - 1;
        $token = '';

        for ($i = 0; $i < $this->length; $i++) {
            $token .= $characters[random_int(min: 0, max: $last)];
        }

        return $token;
    }
}
