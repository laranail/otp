# `OtpService`

The 0.1.x service, `Simtabi\Laranail\Otp\Services\OtpService`, resolved as `laranail.otp` and through
the `Otp` facade. Deprecated in 0.2 in favour of `Codes\CodeStore` and the [`Otp` manager](otp-manager.md), and still working; earliest removal is 1.0. It has three public methods.

## `generate(string $identifier): Otp`

Cancels any code the identifier holds, then stores a new one and returns its model. The returned
model's `token` is the plain code to send; `identifier` and `expires_at` are as stored.

## `validate(string $identifier, string $token): bool`

Returns `true` once for a right code, consuming it. Returns `false` when:

- the identifier has no active code
- the code is wrong (this counts as an attempt)
- the code has expired
- the code was already used
- the identifier reached `max_attempts` wrong codes, which also deletes its code

## `getOtpValidationRules(): array`

Validation rules for the submitted code's shape: `['required', 'string', 'min:N', 'max:N']`, with N
the configured length.

## Resolving it directly

```php
$otp = app('laranail.otp')->generate('amara@example.com');
```

---

[← Docs index](../../README.md#documentation)
