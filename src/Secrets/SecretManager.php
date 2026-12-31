<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Secrets;

use SensitiveParameter;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Algorithms\Hotp;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Eloquent\OtpSecret;
use Simtabi\Laranail\Otp\Eloquent\SecretType;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;
use Simtabi\Laranail\Otp\Events\SecretRemoved;
use Simtabi\Laranail\Otp\Contracts\ReplayGuard;
use Simtabi\Laranail\Otp\Events\SecretEnrolled;
use Simtabi\Laranail\Otp\Events\SecretConfirmed;
use Simtabi\Laranail\Otp\Verification\TotpVerifier;
use Illuminate\Contracts\Encryption\DecryptException;

/**
 * Enrols, confirms and checks the authenticators an owner holds.
 *
 * A secret counts only after a right code has confirmed it, so a mistyped QR scan cannot lock an
 * owner out. A secret that cannot be decrypted (a key change without `previous_keys`) never verifies.
 */
final readonly class SecretManager
{
    public function __construct(private ReplayGuard $guard, private ?Dispatcher $events = null, private ?Limits $limits = null) {}

    public function enroll(Model $owner, ?string $label = null, Algorithm $algorithm = Algorithm::Sha1, int $digits = 6, int $period = 30): OtpSecret
    {
        // Built only to validate the parameters; an illegal combination never reaches the table.
        new Totp(algorithm: $algorithm, digits: $digits, period: $period);

        return $this->store($owner, SecretType::Totp, $label, $algorithm, $digits, $period);
    }

    public function enrollHotp(Model $owner, ?string $label = null, Algorithm $algorithm = Algorithm::Sha1, int $digits = 6): OtpSecret
    {
        new Hotp(algorithm: $algorithm, digits: $digits);

        return $this->store($owner, SecretType::Hotp, $label, $algorithm, $digits, 0);
    }

    /**
     * Confirm an enrolment with a code from the authenticator. False leaves it unconfirmed.
     */
    public function confirm(OtpSecret $secret, #[SensitiveParameter] string $code, ?int $time = null, int $window = 1, int $lookAhead = 10): bool
    {
        if (! $this->verifySecret($secret, $code, $time, $window, $lookAhead)) {
            return false;
        }

        $secret->forceFill(['confirmed_at' => Carbon::now()])->save();
        $this->announce(new SecretConfirmed($secret->owner_type, (string) $secret->owner_id, (int) $secret->getKey(), $secret->type->value));

        return true;
    }

    /**
     * True when the code is right for any confirmed secret of the owner, and has not been used.
     * False, without looking, while the owner is locked out by too many wrong codes.
     */
    public function verify(Model $owner, #[SensitiveParameter] string $code, ?int $time = null, int $window = 1, int $lookAhead = 10): bool
    {
        $subject = $owner->getMorphClass() . ':' . $owner->getKey();

        if ($this->limits?->attempt('totp', $subject) === false) {
            return false;
        }

        $secrets = OtpSecret::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', (string) $owner->getKey())
            ->whereNotNull('confirmed_at')
            ->orderBy('id')
            ->get();

        foreach ($secrets as $secret) {
            if ($this->verifySecret($secret, $code, $time, $window, $lookAhead)) {
                $this->limits?->succeeded('totp', $subject);

                return true;
            }
        }

        return false;
    }

    /**
     * Check one secret. A time-based step is accepted once; a counter moves only if no other request
     * advanced it first, so two requests carrying the same code cannot both pass.
     */
    public function verifySecret(OtpSecret $secret, #[SensitiveParameter] string $code, ?int $time = null, int $window = 1, int $lookAhead = 10): bool
    {
        try {
            $key = $secret->key()->bytes();
        } catch (DecryptException) {
            return false;
        }

        if ($secret->type === SecretType::Totp) {
            return (new TotpVerifier(new Totp($secret->algorithm, $secret->digits, $secret->period), $this->guard))
                ->verify('otp-secret:' . $secret->getKey(), $key, $code, $time, $window);
        }

        $matched = (new Hotp($secret->algorithm, $secret->digits))->verify($key, $code, $secret->counter, $lookAhead);

        if ($matched === null) {
            return false;
        }

        $advanced = OtpSecret::query()
            ->whereKey($secret->getKey())
            ->where('counter', $secret->counter)
            ->update(['counter' => $matched + 1]);

        if ($advanced === 1) {
            $secret->counter = $matched + 1;
            $secret->syncOriginalAttribute('counter');
        }

        return $advanced === 1;
    }

    public function remove(OtpSecret $secret): void
    {
        $secret->delete();
        $this->announce(new SecretRemoved($secret->owner_type, (string) $secret->owner_id, (int) $secret->getKey(), $secret->type->value));
    }

    private function announce(object $event): void
    {
        $this->events?->dispatch($event);
    }

    private function store(Model $owner, SecretType $type, ?string $label, Algorithm $algorithm, int $digits, int $period): OtpSecret
    {
        $secret = OtpSecret::create([
            'owner_type' => $owner->getMorphClass(),
            'owner_id'   => (string) $owner->getKey(),
            'label'      => $label,
            'type'       => $type,
            'secret'     => Secret::generate($algorithm)->base32(),
            'algorithm'  => $algorithm,
            'digits'     => $digits,
            'period'     => $period,
            'counter'    => 0,
        ]);

        $this->announce(new SecretEnrolled($secret->owner_type, (string) $secret->owner_id, (int) $secret->getKey(), $type->value));

        return $secret;
    }
}
