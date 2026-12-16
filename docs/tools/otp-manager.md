# `Otp` manager

`Simtabi\Laranail\Otp\Contracts\Otp` (implemented by `Support\Otp`, reached through the `Otp` facade) is the one entry point for delivered codes, authenticator apps, magic links and recovery codes.

## Subjects

A subject is a user instance (an Eloquent model, or any `Authenticatable`) or a string such as an address being verified. A model becomes `morphClass:key`, so it must be saved first.

## Delivered codes

```php
$issued = Otp::code()
    ->for($user)->purpose('login')
    ->via('mail')->to($user->email)
    ->expiresIn(10)->grouped(3, '-')
    ->send();                          // IssuedCode: channel, destinationHint, expiresAt; code only after ->reveal()

Otp::verify($user, 'login')->code($request->string('code'))->passes();   // true once
```

`send()` checks the limits first, so a refused request does not replace the code a user holds, and forgets the new code if delivery fails. `passes()` applies the verify lockout and throws `RateLimited` while it holds. Every setter returns a new builder, so a shared one is safe. Length and alphabet are application settings, so a code is read the way it was written.

## Other builders

| Call | Does |
|---|---|
| `Otp::link()->for($u)->purpose('login')->route('login.link')->expiresIn(15)->url()` | issue a signed single-use link; `->consume($request)` accepts it |
| `Otp::recovery()->count(8)->issue($user)` | issue recovery codes; `consume`, `remaining`, `reveal` |
| `Otp::totp()->digits(6)->period(30)->enroll($user, 'Phone')` | enrol an authenticator secret; `confirm`, `verify` |

## Testing

`Otp::fake()` captures delivery, switches limits off and keeps everything else real:

```php
$fake = Otp::fake();
Otp::code()->for($user)->purpose('login')->via('mail')->to('ama@example.com')->send();
$fake->assertSent(to: 'ama@example.com');
Otp::verify($user, 'login')->code($fake->lastCode('ama@example.com'))->passes();   // true
```

The 0.1.x calls `generate`, `validate`, `forget` and `getOtpValidationRules` still work on the facade.

---

[← Docs index](../../README.md#documentation)
