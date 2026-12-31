<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Recovery;

use RuntimeException;
use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Codes\Alphabet;
use Simtabi\Laranail\Otp\Codes\CodeFormat;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Events\RecoveryCodeUsed;
use Simtabi\Laranail\Otp\Eloquent\OtpRecoveryCode;
use Illuminate\Contracts\Encryption\DecryptException;
use Simtabi\Laranail\Otp\Events\RecoveryCodesRegenerated;

/**
 * Single-use codes an owner keeps for when the authenticator is lost.
 *
 * A code is found, within its owner's rows, by an HMAC keyed with the application key, and used by one
 * conditional update, so two requests with the same code cannot both pass. Wrong codes count towards
 * the verify lockout for the owner; throttle by client at the edge as for any sign-in step.
 * Settings are read on every call from `laranail.otp.recovery.*`.
 */
final readonly class RecoveryCodes
{
    public function __construct(private Repository $config, private Dispatcher $events, private ?Limits $limits = null) {}

    /**
     * Replace the owner's codes with a new set and return it. This is the only time the codes are
     * in plain form unless the reversible strategy is on.
     *
     * @return list<string>
     */
    public function issue(Model $owner, ?int $count = null): array
    {
        $count ??= $this->config->integer('laranail.otp.recovery.count', 8);
        $length = $this->config->integer('laranail.otp.recovery.length', 10);
        $strategy = $this->strategy();

        if ($count < 1) {
            throw new InvalidArgumentException(message: 'At least one recovery code must be issued.');
        }

        if ($length < 8) {
            throw new InvalidArgumentException(message: 'A recovery code needs at least 8 characters.');
        }

        $format = new CodeFormat(groupSize: max(1, $this->config->integer('laranail.otp.recovery.group', 5)), separator: '-');
        $plain = [];

        while (count($plain) < $count) {
            $plain[$this->randomCode($length)] = true;
        }

        $codes = array_map(static fn (string $raw): string => $format->format($raw), array_keys($plain));
        [$type, $id] = [$owner->getMorphClass(), (string) $owner->getKey()];

        $owned = OtpRecoveryCode::query()->where('owner_type', $type)->where('owner_id', $id);

        $owned->getConnection()->transaction(function () use ($owned, $codes, $type, $id, $strategy): void {
            $owned->delete();

            foreach ($codes as $code) {
                OtpRecoveryCode::create([
                    'owner_type' => $type,
                    'owner_id'   => $id,
                    'code_hash'  => $this->hash($code),
                    'code'       => $strategy === RecoveryStrategy::Reversible ? $code : null,
                ]);
            }
        });

        $this->events->dispatch(new RecoveryCodesRegenerated($type, $id, count($codes)));

        return $codes;
    }

    /**
     * True when the code is one of the owner's unused codes, which is then used up. False, with no
     * code used up, while the owner is locked out by too many wrong ones.
     */
    public function consume(Model $owner, #[SensitiveParameter] string $input): bool
    {
        [$type, $id] = [$owner->getMorphClass(), (string) $owner->getKey()];

        if ($this->limits?->attempt('recovery', $type . ':' . $id) === false) {
            return false;
        }

        $used = OtpRecoveryCode::query()
            ->where('owner_type', $type)
            ->where('owner_id', $id)
            ->where('code_hash', $this->hash($input))
            ->whereNull('used_at')
            ->update(['used_at' => Carbon::now()]);

        if ($used !== 1) {
            return false;
        }

        $this->limits?->succeeded('recovery', $type . ':' . $id);
        $this->events->dispatch(new RecoveryCodeUsed($type, $id, $this->remaining($owner)));

        return true;
    }

    public function remaining(Model $owner): int
    {
        return OtpRecoveryCode::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', (string) $owner->getKey())
            ->whereNull('used_at')
            ->count();
    }

    /**
     * The owner's unused codes, in plain form. Empty under the hashed strategy, and when a stored
     * copy cannot be decrypted, so a key change shows nothing rather than failing.
     *
     * @return list<string>
     */
    public function reveal(Model $owner): array
    {
        $codes = [];

        try {
            foreach (OtpRecoveryCode::query()
                ->where('owner_type', $owner->getMorphClass())
                ->where('owner_id', (string) $owner->getKey())
                ->whereNull('used_at')
                ->whereNotNull('code')
                ->orderBy('id')
                ->get() as $row) {
                $codes[] = (string) $row->getAttribute('code');
            }
        } catch (DecryptException) {
            return [];
        }

        return $codes;
    }

    private function strategy(): RecoveryStrategy
    {
        $setting = $this->config->string('laranail.otp.recovery.strategy', 'hashed');

        return RecoveryStrategy::tryFrom($setting)
            ?? throw new InvalidArgumentException(message: "Configuration value [laranail.otp.recovery.strategy] must be hashed or reversible, [{$setting}] given.");
    }

    private function randomCode(int $length): string
    {
        $alphabet = Alphabet::Crockford->characters();
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    /**
     * Read a code as typed: without separators, in upper case, with Crockford's look-alikes resolved.
     */
    private function normalise(#[SensitiveParameter] string $input): string
    {
        return strtr(strtoupper(preg_replace('/[\s\-]+/', '', $input) ?? $input), ['O' => '0', 'I' => '1', 'L' => '1']);
    }

    private function hash(#[SensitiveParameter] string $code): string
    {
        $key = $this->config->string('app.key');

        if ($key === '') {
            throw new RuntimeException(message: 'The application key [app.key] is not set; recovery codes cannot be stored safely.');
        }

        return hash_hmac(algo: 'sha256', data: $this->normalise($code), key: $key);
    }
}
