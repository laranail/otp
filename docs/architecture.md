# Architecture

How codes are stored, checked and cleaned up, and why.

## Parts

| Part | Role |
|---|---|
| `Simtabi\Laranail\Otp\Services\OtpService` | Issues and checks codes; bound as `laranail.otp` |
| `Simtabi\Laranail\Otp\Facades\Otp` | Facade over `laranail.otp` |
| `Simtabi\Laranail\Otp\Models\Otp` | One row per live code, in the `otps` table |
| `Simtabi\Laranail\Otp\Providers\OtpServiceProvider` | Reads and validates config, registers the service and migrations |

The bare `otp` container key is a deprecated alias of `laranail.otp`. It resolves the same instance
and may be removed in the next minor after 0.1.

## Why codes are hashed, not encrypted

Before this release the code was stored encrypted, which is reversible: anyone with the database and
`APP_KEY` could read live codes. It is now stored as HMAC-SHA256 of the identifier and the code,
keyed with `APP_KEY`. Rotating `APP_KEY` invalidates every live code (`APP_PREVIOUS_KEYS` is
not consulted), which is harmless because codes live only minutes. The identifier is part of the hash, so a code issued to one identifier never
validates for another. Validation hashes the submitted code and looks for an equal row, so the plain
code exists only in the response to `generate()`.

## Why a code is consumed by one delete

Checking a code and then deleting it in two statements lets two concurrent requests with the same
code both succeed. `validate()` instead runs one conditional `DELETE` (right identifier, right hash,
not expired, under the attempt limit) and returns `true` only if it removed a row.

## Why attempts are limited

A short numeric code can be found by guessing if guesses are free. Every call to `validate()`
first reserves an attempt with one bounded `UPDATE` (`attempts = attempts + 1` where
`attempts < max_attempts`), and only a call that won a reservation compares its code. So a burst
of concurrent guesses can compare no more than `max_attempts` codes, and a code whose attempts
reach the limit is deleted.

The limit is per code, and issuing a new code starts a fresh count, so the request limit in
[Limit code requests](recipes/limit-code-requests.md) is required, not optional: without it, a
guesser who keeps asking for codes gets `max_attempts` guesses each time.

Issuing a new code deletes the codes the identifier held. Two resends at the same instant can each
delete and then each insert, so briefly leaving two live codes; the request limit keeps that rare
and both still expire.

## Cleanup

Expired rows are `Prunable`:

```bash
php artisan model:prune --model="Simtabi\Laranail\Otp\Models\Otp"
```

Schedule it in the application's console routes to keep the table small.

---

[← Docs index](../README.md#documentation)
