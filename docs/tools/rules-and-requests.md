# Rules and form requests

Two rules and two base form requests cover the edges of a code form, with one translated message for every failure.

## Rules

| Rule | Checks |
|---|---|
| `Rules\OtpFormat` (also the string `otp_format`) | length and characters for the configured style, however typed (spaces, hyphens, case, Crockford look-alikes). Shape only: nothing is checked or consumed |
| `Rules\ValidOtp::code($subject, $purpose)` | a delivered code, which is used up by being checked |
| `Rules\ValidOtp::totp($owner)` | an authenticator-app code for a user model |
| `Rules\ValidOtp::recovery($owner)` | a recovery code, which is used up |

All three apply the [verify lockout](limits.md): after `verify_max` wrong codes the rule refuses even a right one until the window passes. `Otp::totp()->verify()` and `Otp::recovery()->consume()` called directly do not, so throttle the route that calls them.

Put `ValidOtp` last in a rule list: a rule that fails after it has already consumed the code. A wrong, expired, used,
malformed or locked-out code all fail with `laranail/otp::validation.invalid` ("The code is invalid or has expired."),
so the answer reveals nothing. Laravel skips custom rules for an empty value, so pair them with `required`.

```php
$request->validate(['code' => ['required', 'string', ValidOtp::totp($request->user())]]);
```

## Form requests

`Http\Requests\VerifyOtpRequest` and `SendOtpRequest` are abstract. Extend one and name the subject (a user instance
or a string) and the purpose; `SendOtpRequest` also needs the channel.

```php
final class VerifyLoginCodeRequest extends VerifyOtpRequest
{
    protected function subject(): Authenticatable { return $this->user(); }
    protected function purpose(): string { return 'login'; }
}

$data = $request->toData();                                    // VerifyOtpData: subject, purpose, code
Otp::verify($data->subject, $data->purpose)->code($data->code)->passes();
```

`VerifyOtpRequest` checks shape only, with the same message for a missing, non-text or malformed code, so validation
alone never consumes a code. `SendOtpRequest` requires a `destination` of at most 255 characters; override
`destination()` to read it from the user instead. Both authorize by default and can be overridden.

The `laranail/validation` macros the design lists are not built: that package is not installed here.

---

[← Docs index](../../README.md#documentation)
