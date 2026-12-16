<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Route;
use Simtabi\Laranail\Otp\Links\MagicLinks;

/**
 * Magic links: a signed, expiring URL whose token is also single use on the server.
 */
beforeEach(function (): void {
    Route::get('/magic/login', static fn (): string => 'ok')->name('magic.login');
    app('router')->getRoutes()->refreshNameLookups();
    Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));
});

afterEach(fn () => Carbon::setTestNow());

function magic(): MagicLinks
{
    return new MagicLinks(app(UrlGenerator::class), app('config'));
}

function asRequest(string $url): Request
{
    return Request::create($url);
}

it('issues a link that opens once and names its subject', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');

    expect(magic()->consume(asRequest($url), 'login'))->toBe('user:7')
        ->and(magic()->consume(asRequest($url), 'login'))->toBeNull();
});

it('refuses a link whose query was changed', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');

    expect(magic()->consume(asRequest(str_replace('user%3A7', 'user%3A8', $url)), 'login'))->toBeNull()
        ->and(magic()->consume(asRequest($url . '&x=1'), 'login'))->toBeNull()
        ->and(magic()->consume(asRequest($url), 'login'))->toBe('user:7');
});

it('refuses a correctly signed link for another subject, because the token is bound to its subject', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    $forged = app(UrlGenerator::class)->temporarySignedRoute('magic.login', now()->addMinutes(15), ['subject' => 'user:8', 'token' => $query['token']]);

    expect(magic()->consume(asRequest($forged), 'login'))->toBeNull()
        ->and(magic()->consume(asRequest($url), 'login'))->toBe('user:7');
});

it('refuses an expired link, and the signature carries the expiry', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login', minutes: 5);

    Carbon::setTestNow(Carbon::now()->addMinutes(6));

    expect(magic()->consume(asRequest($url), 'login'))->toBeNull();
});

it('refuses a link whose row has expired even when the signature still holds', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');
    DB::table('otps')->update(['expires_at' => Carbon::now()->subMinute()]);

    expect(magic()->consume(asRequest($url), 'login'))->toBeNull();
});

it('does not burn a link when it is offered for another purpose', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');

    expect(magic()->consume(asRequest($url), 'email-change'))->toBeNull()
        ->and(magic()->consume(asRequest($url), 'login'))->toBe('user:7');
});

it('keeps several outstanding links independent', function (): void {
    $first = magic()->issue('user:7', 'login', 'magic.login');
    $second = magic()->issue('user:7', 'login', 'magic.login');

    expect(magic()->consume(asRequest($second), 'login'))->toBe('user:7')
        ->and(magic()->consume(asRequest($first), 'login'))->toBe('user:7');
});

it('stores a keyed hash, never the token or the subject', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $dump = json_encode(DB::table('otps')->get()->all(), JSON_THROW_ON_ERROR);

    expect($dump)->not->toContain($query['token'])->not->toContain('user:7');
});

it('can revoke every link of a subject and purpose', function (): void {
    $url = magic()->issue('user:7', 'login', 'magic.login');
    $other = magic()->issue('user:7', 'email-change', 'magic.login');

    magic()->revoke('user:7', 'login');

    expect(magic()->consume(asRequest($url), 'login'))->toBeNull()
        ->and(magic()->consume(asRequest($other), 'email-change'))->toBe('user:7');
});

it('refuses a lifetime under one minute and an empty subject', function (int $minutes, string $subject): void {
    magic()->issue($subject, 'login', 'magic.login', minutes: $minutes);
})->with([[0, 'user:7'], [15, '']])->throws(InvalidArgumentException::class);

it('does not touch codes held in the same table', function (): void {
    app('laranail.otp')->generate('user:7');
    $url = magic()->issue('user:7', 'login', 'magic.login');
    magic()->consume(asRequest($url), 'login');

    expect(DB::table('otps')->where('identifier', 'user:7')->count())->toBe(1);
});
