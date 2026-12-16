<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Support;

use Stringable;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Simtabi\Laranail\Otp\Links\MagicLinks;
use Illuminate\Contracts\Events\Dispatcher;
use Simtabi\Laranail\Otp\Delivery\Deliverer;
use Illuminate\Contracts\Auth\Authenticatable;
use Simtabi\Laranail\Otp\Builders\CodeBuilder;
use Simtabi\Laranail\Otp\Builders\LinkBuilder;
use Simtabi\Laranail\Otp\Builders\TotpBuilder;
use Simtabi\Laranail\Otp\Secrets\SecretManager;
use Simtabi\Laranail\Otp\Apps\AuthenticatorApps;
use Simtabi\Laranail\Otp\Builders\VerifyBuilder;
use Simtabi\Laranail\Otp\Models\Otp as OtpModel;
use Simtabi\Laranail\Otp\Recovery\RecoveryCodes;
use Simtabi\Laranail\Otp\Builders\RecoveryBuilder;
use Simtabi\Laranail\Otp\Contracts\Otp as OtpContract;

/**
 * The entry point. It holds the collaborators and hands out immutable builders; it keeps no per-request state.
 */
final readonly class Otp implements OtpContract
{
    public function __construct(
        private CodeStore $store,
        private Deliverer $deliverer,
        private Limits $limits,
        private MagicLinks $links,
        private RecoveryCodes $recovery,
        private SecretManager $secrets,
        private AuthenticatorApps $apps,
        private Dispatcher $events,
    ) {}

    public function code(): CodeBuilder
    {
        return new CodeBuilder($this->store, $this->deliverer, $this->limits);
    }

    public function verify(Authenticatable|Stringable|string $subject, string $purpose = 'default'): VerifyBuilder
    {
        return new VerifyBuilder($this->store, $this->limits, $this->events, Subject::key($subject), $purpose);
    }

    public function link(): LinkBuilder
    {
        return new LinkBuilder($this->links);
    }

    public function recovery(): RecoveryBuilder
    {
        return new RecoveryBuilder($this->recovery);
    }

    public function totp(): TotpBuilder
    {
        return new TotpBuilder($this->secrets, $this->apps);
    }

    public function apps(): AuthenticatorApps
    {
        return $this->apps;
    }

    public function generate(string $identifier): OtpModel
    {
        return $this->store->generate($identifier);
    }

    public function validate(string $identifier, string $token): bool
    {
        return $this->store->validate($identifier, $token);
    }

    public function forget(string $identifier): void
    {
        $this->store->forget($identifier);
    }

    public function getOtpValidationRules(): array
    {
        return $this->store->getOtpValidationRules();
    }
}
