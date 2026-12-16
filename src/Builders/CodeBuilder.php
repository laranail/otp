<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use Stringable;
use LogicException;
use InvalidArgumentException;
use Simtabi\Laranail\Otp\Delivery\Mask;
use Simtabi\Laranail\Otp\Limits\Limits;
use Simtabi\Laranail\Otp\Codes\CodeStore;
use Simtabi\Laranail\Otp\Support\Subject;
use Simtabi\Laranail\Otp\Codes\CodeFormat;
use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Delivery\Deliverer;
use Illuminate\Contracts\Auth\Authenticatable;
use Simtabi\Laranail\Otp\Delivery\DeliveryException;

/**
 * Builds and sends one delivered code. Every setter returns a new builder, so a shared one is safe.
 *
 * Length and alphabet come from `laranail.otp.*`, not from here: verifying has to read the code
 * the same way it was written, and that is only true of one setting for the whole application.
 */
final readonly class CodeBuilder
{
    public function __construct(
        private CodeStore $store,
        private Deliverer $deliverer,
        private Limits $limits,
        private ?string $subject = null,
        private string $purpose = 'default',
        private ?string $channel = null,
        private ?string $destination = null,
        private ?int $minutes = null,
        private ?CodeFormat $format = null,
        private bool $reveal = false,
    ) {}

    public function for(Authenticatable|Stringable|string $subject): self
    {
        return $this->with(subject: Subject::key($subject));
    }

    public function purpose(string $purpose): self
    {
        if ($purpose === '' || str_contains($purpose, ':')) {
            throw new InvalidArgumentException(message: 'A purpose must be a non-empty word without a colon.');
        }

        return $this->with(purpose: $purpose);
    }

    public function via(string $channel): self
    {
        return $this->with(channel: $channel);
    }

    public function to(string $destination): self
    {
        return $this->with(destination: $destination);
    }

    public function expiresIn(int $minutes): self
    {
        if ($minutes < 1) {
            throw new InvalidArgumentException(message: 'A code must last at least one minute.');
        }

        return $this->with(minutes: $minutes);
    }

    public function grouped(int $size = 3, string $separator = '-'): self
    {
        return $this->with(format: new CodeFormat($size, $separator));
    }

    public function reveal(): self
    {
        return $this->with(reveal: true);
    }

    /**
     * Check the limits, issue the code, deliver it, and forget it again if delivery fails.
     *
     * @throws DeliveryException
     * @throws \Simtabi\Laranail\Otp\Limits\RateLimited
     */
    public function send(): IssuedCode
    {
        if ($this->subject === null || $this->channel === null || $this->destination === null) {
            throw new LogicException(message: 'A code needs a subject (for), a channel (via) and a destination (to) before it is sent.');
        }

        $identifier = $this->purpose . ':' . $this->subject;

        $this->limits->send($this->destination);

        $otp = $this->store->generate($identifier);
        $plain = (string) $otp->token;

        if ($this->minutes !== null) {
            $otp->forceFill(['expires_at' => now()->addMinutes($this->minutes)])->save();
        }

        $expires = $otp->expires_at;
        $minutes = max(1, (int) ceil(now()->diffInSeconds($expires, absolute: true) / 60));

        try {
            $this->deliverer->deliver($this->channel, new Message(
                destination: $this->destination,
                code: $this->format?->format($plain) ?? $plain,
                expiresInMinutes: $minutes,
                purpose: $this->purpose,
                subject: $this->subject,
            ));
        } catch (DeliveryException $exception) {
            $this->store->forget($identifier);

            throw $exception;
        }

        return new IssuedCode($this->channel, Mask::destination($this->destination), $expires->toDateTimeImmutable(), $this->reveal ? $plain : null);
    }

    private function with(
        ?string $subject = null,
        ?string $purpose = null,
        ?string $channel = null,
        ?string $destination = null,
        ?int $minutes = null,
        ?CodeFormat $format = null,
        ?bool $reveal = null,
    ): self {
        return new self(
            $this->store,
            $this->deliverer,
            $this->limits,
            $subject ?? $this->subject,
            $purpose ?? $this->purpose,
            $channel ?? $this->channel,
            $destination ?? $this->destination,
            $minutes ?? $this->minutes,
            $format ?? $this->format,
            $reveal ?? $this->reveal,
        );
    }
}
