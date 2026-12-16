<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Testing;

use PHPUnit\Framework\Assert;
use Simtabi\Laranail\Otp\Delivery\Message;
use Simtabi\Laranail\Otp\Delivery\ArrayChannel;

/**
 * What `Otp::fake()` returns. Delivery is captured, limits are off, and everything else is real,
 * so a test sends a code, reads it back with `lastCode()` and verifies it through the real store.
 */
final readonly class OtpFake
{
    public function __construct(private ArrayChannel $outbox) {}

    /**
     * @return list<Message>
     */
    public function sent(?string $to = null, ?string $purpose = null): array
    {
        return array_values(array_filter(
            $this->outbox->sent(),
            static fn (Message $m): bool => ($to === null || $m->destination === $to) && ($purpose === null || $m->purpose === $purpose),
        ));
    }

    public function assertSent(?string $to = null, ?string $purpose = null): void
    {
        Assert::assertNotEmpty($this->sent($to, $purpose), 'No matching code was sent.');
    }

    public function assertSentTimes(int $times, ?string $to = null, ?string $purpose = null): void
    {
        Assert::assertCount($times, $this->sent($to, $purpose));
    }

    public function assertNothingSent(): void
    {
        Assert::assertSame([], $this->outbox->sent(), 'A code was sent.');
    }

    public function lastCode(?string $to = null): string
    {
        $matching = $this->sent($to);

        Assert::assertNotEmpty($matching, 'No code was sent to read.');

        return $matching[count($matching) - 1]->code;
    }
}
