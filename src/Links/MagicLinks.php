<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Otp\Links;

use RuntimeException;
use SensitiveParameter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Illuminate\Support\Carbon;
use Illuminate\Routing\UrlGenerator;
use Simtabi\Laranail\Otp\Models\Otp;
use Illuminate\Contracts\Config\Repository;

/**
 * Sign-in and confirmation links that work once.
 *
 * Two checks, in this order: Laravel's signed-URL signature, which also carries the expiry and
 * rejects any change to the query, then a single conditional delete of the server-side row, so the
 * same link cannot be used twice and can be revoked. The row holds a keyed hash of
 * the token, under an identifier that is a keyed hash of purpose and subject: neither the token nor the subject is stored in clear.
 * Rows share the codes table and are found by an identifier that no delivered code can have.
 *
 * Opening a link by a mail scanner that prefetches URLs will use it up: send the link to a page
 * that asks for a click, and consume on that page's POST, when that matters.
 */
final readonly class MagicLinks
{
    public function __construct(private UrlGenerator $url, private Repository $config) {}

    /**
     * @param array<string, scalar> $parameters extra route parameters, signed with the rest
     *
     * @return string a signed, absolute URL; hand it to the subject through a channel
     */
    public function issue(string $subject, string $purpose, string $route, int $minutes = 15, array $parameters = []): string
    {
        if ($subject === '' || $purpose === '') {
            throw new InvalidArgumentException(message: 'A magic link needs a subject and a purpose.');
        }

        if ($minutes < 1) {
            throw new InvalidArgumentException(message: 'A magic link must last at least one minute.');
        }

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expires = Carbon::now()->addMinutes($minutes);

        Otp::create([
            'identifier' => $this->identifier($subject, $purpose),
            'token'      => $this->hash($token),
            'expires_at' => $expires,
        ]);

        return $this->url->temporarySignedRoute($route, $expires, ['subject' => $subject, 'token' => $token] + $parameters);
    }

    /**
     * The subject the link was issued for, or null when the signature, expiry, purpose or token is wrong or the link was used.
     */
    public function consume(Request $request, string $purpose): ?string
    {
        $subject = $request->query('subject');
        $token = $request->query('token');

        if (! $this->url->hasValidSignature($request) || ! is_string($subject) || ! is_string($token) || $subject === '' || $token === '') {
            return null;
        }

        $used = Otp::query()
            ->active()
            ->where('identifier', $this->identifier($subject, $purpose))
            ->where('token', $this->hash($token))
            ->delete();

        return $used > 0 ? $subject : null;
    }

    /**
     * Invalidate every outstanding link for the subject and purpose.
     */
    public function revoke(string $subject, string $purpose): void
    {
        Otp::query()->where('identifier', $this->identifier($subject, $purpose))->delete();
    }

    private function identifier(string $subject, string $purpose): string
    {
        return 'magic:' . hash_hmac('sha256', $purpose . "\0" . $subject, $this->key());
    }

    private function hash(#[SensitiveParameter] string $token): string
    {
        return hash_hmac('sha256', $token, $this->key());
    }

    private function key(): string
    {
        $key = $this->config->string('app.key');

        if ($key === '') {
            throw new RuntimeException(message: 'The application key [app.key] is not set; magic links cannot be issued safely.');
        }

        return $key;
    }
}
