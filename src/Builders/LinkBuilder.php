<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Builders;

use Stringable;
use LogicException;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Simtabi\Laranail\Otp\Support\Subject;
use Simtabi\Laranail\Otp\Links\MagicLinks;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Builds a magic link, or accepts one. Delivering the URL is the application's own mail, because
 * a link needs wording a code does not.
 */
final readonly class LinkBuilder
{
    /**
     * @param array<string, scalar> $parameters
     */
    public function __construct(
        private MagicLinks $links,
        private ?string $subject = null,
        private string $purpose = 'default',
        private ?string $route = null,
        private int $minutes = 15,
        private array $parameters = [],
    ) {}

    public function for(Authenticatable|Stringable|string $subject): self
    {
        return new self($this->links, Subject::key($subject), $this->purpose, $this->route, $this->minutes, $this->parameters);
    }

    public function purpose(string $purpose): self
    {
        if ($purpose === '') {
            throw new InvalidArgumentException(message: 'A purpose must not be empty.');
        }

        return new self($this->links, $this->subject, $purpose, $this->route, $this->minutes, $this->parameters);
    }

    public function route(string $route): self
    {
        return new self($this->links, $this->subject, $this->purpose, $route, $this->minutes, $this->parameters);
    }

    public function expiresIn(int $minutes): self
    {
        if ($minutes < 1) {
            throw new InvalidArgumentException(message: 'A link must last at least one minute.');
        }

        return new self($this->links, $this->subject, $this->purpose, $this->route, $minutes, $this->parameters);
    }

    /**
     * @param array<string, scalar> $parameters
     */
    public function with(array $parameters): self
    {
        return new self($this->links, $this->subject, $this->purpose, $this->route, $this->minutes, $parameters);
    }

    public function url(): string
    {
        if ($this->subject === null || $this->route === null) {
            throw new LogicException(message: 'A link needs a subject (for) and a route (route).');
        }

        return $this->links->issue($this->subject, $this->purpose, $this->route, $this->minutes, $this->parameters);
    }

    public function consume(Request $request): ?string
    {
        return $this->links->consume($request, $this->purpose);
    }

    public function revoke(Authenticatable|Stringable|string $subject): void
    {
        $this->links->revoke(Subject::key($subject), $this->purpose);
    }
}
