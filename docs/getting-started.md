# Getting started

Issue a code, send it, and check what the user types back.

## Issue a code

```php
use Simtabi\Laranail\Otp\Facades\Otp;

$otp = Otp::generate('amara@example.com');

Mail::to('amara@example.com')->send(new LoginCode($otp->token));
```

`$otp->token` holds the plain code only on the model `generate()` returns. The database keeps a keyed
hash, so a model read back later cannot show the code. Issuing a new code for the same identifier
cancels any code it already holds.

## Check the code

```php
if (! Otp::validate('amara@example.com', $request->input('otp'))) {
    return back()->withErrors(['otp' => 'That code is wrong or has expired.']);
}
```

A right code is consumed: it validates once. Each check uses one of the code's `OTP_MAX_ATTEMPTS`
attempts (5 by default); when they are used up the code is deleted and the user needs a new one.
Rate-limit code requests too: see [Limit code requests](recipes/limit-code-requests.md).

## Validate the input's shape

```php
Validator::make($input, [
    'identifier' => ['required', 'string'],
    'otp'        => Otp::getOtpValidationRules(), // ['required', 'string', 'min:6', 'max:6']
]);
```

## Next

- [Configuration](configuration.md) for code length, lifetime, characters and attempts
- [`OtpService`](tools/otp-service.md) for every method and when it returns `false`

---

[← Docs index](../README.md#documentation)
