<?php

declare(strict_types=1);

use PragmaRX\Google2FA\Google2FA;
use Simtabi\Laranail\Otp\Algorithms\Hotp;
use Simtabi\Laranail\Otp\Algorithms\Totp;
use Simtabi\Laranail\Otp\Algorithms\Base32;
use Simtabi\Laranail\Otp\Algorithms\KeyUri;
use Simtabi\Laranail\Otp\Algorithms\Secret;
use Simtabi\Laranail\Otp\Algorithms\Algorithm;

/**
 * RFC 4226 Appendix D and RFC 6238 Appendix B vectors, RFC 4648 base32, and a cross-check
 * against pragmarx/google2fa on random secrets.
 */
function rfcKey(Algorithm $algorithm): string
{
    // @credential-literal-exempt: RFC 4226 Appendix D and RFC 6238 Appendix B published test vector
    $ascii = '1234567890123456789012345678901234567890123456789012345678901234';

    return substr($ascii, 0, $algorithm->keyLength());
}

it('matches every RFC 4226 Appendix D value', function (): void {
    $expected = ['755224', '287082', '359152', '969429', '338314', '254676', '287922', '162583', '399871', '520489'];
    $hotp = new Hotp;
    $seen = 0;

    foreach ($expected as $counter => $code) {
        expect($hotp->generate(rfcKey(Algorithm::Sha1), $counter))->toBe($code);
        $seen++;
    }

    expect($seen)->toBe(10);
});

it('matches the RFC 6238 Appendix B values for SHA-1, SHA-256 and SHA-512', function (): void {
    $vectors = [
        59          => ['94287082', '46119246', '90693936'],
        1111111109  => ['07081804', '68084774', '25091201'],
        1111111111  => ['14050471', '67062674', '99943326'],
        1234567890  => ['89005924', '91819424', '93441116'],
        2000000000  => ['69279037', '90698825', '38618901'],
        20000000000 => ['65353130', '77737706', '47863826'],
    ];
    $checked = 0;

    foreach ($vectors as $time => $codes) {
        foreach ([Algorithm::Sha1, Algorithm::Sha256, Algorithm::Sha512] as $i => $algorithm) {
            $totp = new Totp(algorithm: $algorithm, digits: 8);
            expect($totp->at(rfcKey($algorithm), $time))->toBe($codes[$i]);
            $checked++;
        }
    }

    expect($checked)->toBe(18);
});

it('encodes and decodes the RFC 4648 base32 vectors', function (): void {
    $vectors = ['' => '', 'f' => 'MY', 'fo' => 'MZXQ', 'foo' => 'MZXW6', 'foob' => 'MZXW6YQ', 'fooba' => 'MZXW6YTB', 'foobar' => 'MZXW6YTBOI'];

    foreach ($vectors as $plain => $encoded) {
        expect(Base32::encode((string) $plain))->toBe($encoded)
            ->and(Base32::decode($encoded))->toBe((string) $plain);
    }

    expect(count($vectors))->toBe(7);
});

it('decodes base32 typed in lower case, grouped, or padded', function (): void {
    expect(Base32::decode('mzxw 6ytb-oi======'))->toBe('foobar');
});

it('refuses a character outside the base32 alphabet', function (): void {
    Base32::decode('MZXW1');
})->throws(InvalidArgumentException::class);

it('refuses digits outside 6 to 8, a period under 1 and a short key', function (string $case): void {
    match ($case) {
        'digits 5' => new Hotp(digits: 5),
        'digits 9' => new Totp(digits: 9),
        'period 0' => new Totp(period: 0),
        'key 8 b'  => (new Hotp)->generate(str_repeat('k', 8), 0),
        'counter'  => (new Hotp)->generate(str_repeat('k', 20), -1),
    };
})->with(['digits 5', 'digits 9', 'period 0', 'key 8 b', 'counter'])->throws(InvalidArgumentException::class);

it('verifies inside the window and reports the matched step', function (): void {
    $totp = new Totp;
    $key = Secret::generate()->bytes();
    $time = 1_700_000_010;
    $step = intdiv($time, 30);

    expect($totp->verify($key, $totp->at($key, $time), $time))->toBe($step)
        ->and($totp->verify($key, $totp->at($key, $time - 30), $time))->toBe($step - 1)
        ->and($totp->verify($key, $totp->at($key, $time + 30), $time))->toBe($step + 1)
        ->and($totp->verify($key, $totp->at($key, $time + 90), $time))->toBeNull()
        ->and($totp->verify($key, $totp->at($key, $time - 30), $time, window: 0))->toBeNull();
});

it('rejects a malformed code without comparing it', function (string $typed): void {
    $totp = new Totp;
    $key = Secret::generate()->bytes();

    expect($totp->verify($key, $typed, 1_700_000_010))->toBeNull();
})->with(['', '12345', '1234567', 'abcdef', '12 3456 ']);

it('accepts a code typed with a space or hyphen', function (): void {
    $totp = new Totp;
    $key = Secret::generate()->bytes();
    $code = $totp->at($key, 1_700_000_010);

    expect($totp->verify($key, substr($code, 0, 3) . ' ' . substr($code, 3), 1_700_000_010))->not->toBeNull();
});

it('uses the framework clock when no time is given', function (): void {
    $this->travelTo(Illuminate\Support\Carbon::createFromTimestampUTC(1_700_000_010));
    $totp = new Totp;
    $key = Secret::generate()->bytes();

    expect($totp->verify($key, $totp->at($key, 1_700_000_010)))->toBe(intdiv(1_700_000_010, 30));
});

it('finds a counter inside the look-ahead and reports the matched counter', function (): void {
    $hotp = new Hotp;
    $key = Secret::generate()->bytes();

    expect($hotp->verify($key, $hotp->generate($key, 7), counter: 5, lookAhead: 3))->toBe(7)
        ->and($hotp->verify($key, $hotp->generate($key, 9), counter: 5, lookAhead: 3))->toBeNull()
        ->and($hotp->verify($key, $hotp->generate($key, 4), counter: 5, lookAhead: 3))->toBeNull();
});

it('generates a secret sized to the algorithm and round-trips it through base32', function (Algorithm $algorithm): void {
    $secret = Secret::generate($algorithm);

    expect(strlen($secret->bytes()))->toBe($algorithm->keyLength())
        ->and(Secret::fromBase32($secret->base32())->bytes())->toBe($secret->bytes())
        ->and(Secret::generate($algorithm)->bytes())->not->toBe($secret->bytes());
})->with([Algorithm::Sha1, Algorithm::Sha256, Algorithm::Sha512]);

it('keeps the secret out of debug output and refuses serialisation', function (): void {
    $secret = Secret::generate();

    expect(print_r($secret, true))->not->toContain($secret->base32())
        ->and(fn () => serialize($secret))->toThrow(LogicException::class);
});

it('builds an otpauth key uri with an encoded label and every parameter', function (): void {
    $secret = Secret::fromBase32('JBSWY3DPEHPK3PXP');
    $uri = KeyUri::totp(secret: $secret, account: 'ama@example.com', issuer: 'Acme & Co', digits: 8, period: 60, algorithm: Algorithm::Sha256);

    expect($uri)->toBe('otpauth://totp/Acme%20%26%20Co:ama%40example.com?secret=JBSWY3DPEHPK3PXP&issuer=Acme%20%26%20Co&algorithm=SHA256&digits=8&period=60')
        ->and(KeyUri::hotp(secret: $secret, account: 'ama', issuer: 'Acme', counter: 3))
        ->toBe('otpauth://hotp/Acme:ama?secret=JBSWY3DPEHPK3PXP&issuer=Acme&algorithm=SHA1&digits=6&counter=3');
});

it('refuses a colon in the issuer or account of a key uri', function (): void {
    KeyUri::totp(secret: Secret::generate(), account: 'a:b', issuer: 'Acme');
})->throws(InvalidArgumentException::class);

it('agrees with pragmarx/google2fa on random secrets and times', function (): void {
    $google = new Google2FA;
    $totp = new Totp;
    $checked = 0;

    for ($i = 0; $i < 25; $i++) {
        $secret = Secret::generate();
        $step = random_int(1, 90_000_000);

        expect($totp->at($secret->bytes(), $step * 30))->toBe($google->oathTotp($secret->base32(), $step));
        $checked++;
    }

    expect($checked)->toBe(25);
});
