# Getting started

Send a code, check what the user types back, and add an authenticator app and recovery codes.

## Send a code

```php
use Simtabi\Laranail\Otp\Facades\Otp;

Otp::code()
    ->for($user)->purpose('login')
    ->via('mail')->to($user->email)
    ->expiresIn(10)
    ->send();
```

The subject is the user instance (or a string such as an address you are verifying). `send()` applies the [limits](tools/limits.md) first and forgets the code again if the channel fails. A new code for the same subject and purpose replaces the old one.

## Check it

```php
if (! Otp::verify($user, 'login')->code($request->string('code'))->passes()) {
    return back()->withErrors(['code' => 'The code is invalid or has expired.']);
}
```

A right code is consumed: it passes once. Wrong guesses count against the code's attempts and the subject's lockout, and `passes()` throws `RateLimited` while a lockout holds. To validate in a form request, use the [rules and requests](tools/rules-and-requests.md): `OtpFormat` for shape and `ValidOtp` to check and consume.

## Add the form

```blade
<x-laranail-otp::form action="{{ route('otp.verify') }}" :error="$errors->first('code')" resend="{{ route('otp.resend') }}" :retry-after="$retryAfter" />
<script type="module" src="{{ asset('vendor/laranail/otp/js/otp.js') }}" data-otp-auto></script>
```

Publish the assets first: `php artisan vendor:publish --tag=laranail::otp-assets`. The form works without the script. See [Blade components](tools/blade-components.md) and [JavaScript module](tools/javascript.md).

## Authenticator app and recovery codes

```php
$secret = Otp::totp()->forApp('google-authenticator')->enroll($user);
$uri = Otp::totp()->uri($secret, $user->email, 'Acme');       // show as a QR code and a setup key
Otp::totp()->confirm($secret, $request->string('code'));       // the first code from the app

$codes = Otp::recovery()->issue($user);                        // show once
```

Details: [Authenticator apps and TOTP](tools/totp.md), [Recovery codes](tools/recovery-codes.md), and [Magic links](tools/magic-links.md) for sign-in by link.

## Test it

```php
$fake = Otp::fake();
Otp::code()->for($user)->purpose('login')->via('mail')->to('ama@example.com')->send();
Otp::verify($user, 'login')->code($fake->lastCode('ama@example.com'))->passes();   // true
```

While developing, [dev and demo mode](tools/dev-and-demo-mode.md) captures messages instead of sending them.

## Next

- [Configuration](configuration.md) for every setting
- [`Otp` manager](tools/otp-manager.md) for every builder
- [Doctor command](tools/doctor.md) to check the setup before deploying

---

[← Docs index](../README.md#documentation)
