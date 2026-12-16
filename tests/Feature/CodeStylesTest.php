<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Simtabi\Laranail\Otp\Facades\Otp;
use Simtabi\Laranail\Otp\Codes\Alphabet;
use Simtabi\Laranail\Otp\Codes\Settings;
use Simtabi\Laranail\Otp\Codes\CodeFormat;

/**
 * Code alphabets, how a typed code is read back, display grouping, and the decoy path.
 */
it('resolves a named alphabet and passes a literal one through', function (): void {
    expect(Alphabet::resolve('numeric'))->toBe('0123456789')
        ->and(Alphabet::resolve('alphanumeric'))->toBe('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789')
        ->and(Alphabet::resolve('crockford'))->toBe('0123456789ABCDEFGHJKMNPQRSTVWXYZ')
        ->and(Alphabet::resolve('xyz789'))->toBe('xyz789');
});

it('reads a named alphabet from configuration', function (): void {
    config(['laranail.otp.characters' => 'crockford']);

    expect(Settings::fromConfig(app('config'))->characters)->toBe(Alphabet::Crockford->characters());
});

it('issues codes from the Crockford alphabet, without I, L, O or U', function (): void {
    config(['laranail.otp.characters' => 'crockford', 'laranail.otp.length' => 8]);
    $all = '';

    for ($i = 0; $i < 200; $i++) {
        $all .= Otp::generate("user{$i}@example.com")->token;
    }

    expect($all)->toHaveLength(1600)
        ->and(preg_match('/^[0-9A-HJKMNP-TV-Z]+$/', $all))->toBe(1);
});

it('accepts a Crockford code typed in lower case or with look-alike letters', function (): void {
    config(['laranail.otp.characters' => 'crockford', 'laranail.otp.length' => 8]);

    for ($tries = 0; $tries < 500; $tries++) {
        $otp = Otp::generate('ama@example.com');

        if (preg_match('/[01]/', $otp->token) === 1) {
            break;
        }
    }

    expect(preg_match('/[01]/', $otp->token))->toBe(1);

    $typed = strtolower(strtr($otp->token, ['0' => 'O', '1' => 'l']));

    expect(Otp::validate('ama@example.com', $typed))->toBeTrue();
});

it('accepts an upper-case alphabet typed in lower case, and keeps a mixed-case one exact', function (): void {
    config(['laranail.otp.characters' => 'ABCDEFGH', 'laranail.otp.length' => 8]);
    $upper = Otp::generate('ama@example.com');

    expect(Otp::validate('ama@example.com', strtolower($upper->token)))->toBeTrue();

    config(['laranail.otp.characters' => 'aAbB', 'laranail.otp.length' => 12]);

    for ($tries = 0; $tries < 500; $tries++) {
        $mixed = Otp::generate('kofi@example.com');

        if ($mixed->token !== strtolower($mixed->token) && $mixed->token !== strtoupper($mixed->token)) {
            break;
        }
    }

    expect($mixed->token)->not->toBe(strtolower($mixed->token))->not->toBe(strtoupper($mixed->token));

    expect(Otp::validate('kofi@example.com', strtolower($mixed->token)))->toBeFalse()
        ->and(Otp::validate('kofi@example.com', $mixed->token))->toBeTrue();
});

it('draws every character of the alphabet about equally often', function (): void {
    config(['laranail.otp.characters' => '0123456789', 'laranail.otp.length' => 10]);
    $counts = array_fill_keys(str_split('0123456789'), 0);

    for ($i = 0; $i < 2000; $i++) {
        foreach (str_split(Otp::generate("u{$i}@example.com")->token) as $char) {
            $counts[$char]++;
        }
    }

    expect(array_sum($counts))->toBe(20000);

    foreach ($counts as $count) {
        expect($count)->toBeGreaterThan(1700)->toBeLessThan(2300);
    }
});

it('groups a code for display', function (string $code, int $size, string $expected): void {
    expect((new CodeFormat(groupSize: $size, separator: '-'))->format($code))->toBe($expected);
})->with([
    ['123456', 3, '123-456'],
    ['12345678', 4, '1234-5678'],
    ['1234567', 3, '123-456-7'],
    ['1234', 6, '1234'],
    ['', 3, ''],
]);

it('refuses a group size under 1 or an empty separator', function (int $size, string $separator): void {
    new CodeFormat(groupSize: $size, separator: $separator);
})->with([[0, '-'], [3, '']])->throws(InvalidArgumentException::class);

it('runs the same queries for an identifier that holds no code as for a wrong guess', function (): void {
    Otp::generate('ama@example.com');
    $count = function (string $identifier): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Otp::validate($identifier, '000000');

        return count(DB::getQueryLog());
    };

    $known = $count('ama@example.com');
    $unknown = $count('nobody@example.com');

    expect($unknown)->toBe($known)->and($known)->toBeGreaterThan(1);
});

it('does not let the decoy consume a code that exists', function (): void {
    $otp = Otp::generate('ama@example.com');
    config(['laranail.otp.max_attempts' => 1]);

    Otp::validate('ama@example.com', 'wrong-guess');
    Otp::validate('ama@example.com', 'wrong-guess');

    expect(Otp::validate('ama@example.com', $otp->token))->toBeFalse();
});
