<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Modes;

use Closure;
use SensitiveParameter;
use InvalidArgumentException;
use Illuminate\Contracts\Config\Repository;

/**
 * Decides, per call, whether the package is in a sandbox.
 *
 * Settings are read from `laranail.otp.mode.*` on every call. The mode fails closed: a sandbox
 * driver in an environment that is not listed in `environments` reads as `Off`, with the reason
 * in `problem()`, so a demo setting that reaches production cannot open a fixed-code door.
 * The `auto` driver follows `laranail/demo-mode` when it is installed and active.
 */
final readonly class ModeResolver
{
    /**
     * @param Closure(): bool $demoModeActive whether `laranail/demo-mode` is installed and active
     */
    public function __construct(private Repository $config, private string $environment, private Closure $demoModeActive) {}

    public function mode(): Mode
    {
        $requested = $this->requested();

        if ($requested === Mode::Off) {
            return Mode::Off;
        }

        return $this->allowedHere() ? $requested : Mode::Off;
    }

    public function isSandbox(): bool
    {
        return $this->mode() !== Mode::Off;
    }

    /**
     * Why a requested sandbox is not active, or null when nothing is wrong. Read by the doctor command.
     */
    public function problem(): ?string
    {
        if ($this->requested() === Mode::Off || $this->allowedHere()) {
            return null;
        }

        return "Mode [{$this->requested()->value}] is requested but the environment [{$this->environment}] is not in laranail.otp.mode.environments; running as off.";
    }

    public function fixedCode(): ?string
    {
        if (! $this->isSandbox()) {
            return null;
        }

        $code = $this->config->get('laranail.otp.mode.fixed_code');

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * True when a sandbox is active, a fixed code is set and the input is that code, however it is typed.
     */
    public function acceptsFixedCode(#[SensitiveParameter] string $input): bool
    {
        $fixed = $this->fixedCode();
        $typed = $this->strip($input);

        return $fixed !== null && $typed !== '' && hash_equals($this->strip($fixed), $typed);
    }

    private function requested(): Mode
    {
        $driver = $this->config->string('laranail.otp.mode.driver', 'off');

        if ($driver === 'auto') {
            return ($this->demoModeActive)() ? Mode::Demo : Mode::Off;
        }

        return Mode::tryFrom($driver)
            ?? throw new InvalidArgumentException(message: "Configuration value [laranail.otp.mode.driver] must be off, dev, demo or auto, [{$driver}] given.");
    }

    private function allowedHere(): bool
    {
        /** @var list<string> $allowed */
        $allowed = (array) $this->config->get('laranail.otp.mode.environments', ['local', 'testing', 'demo', 'staging']);

        return in_array($this->environment, $allowed, true);
    }

    private function strip(string $value): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', $value) ?? $value);
    }
}
