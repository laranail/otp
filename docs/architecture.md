# Architecture

How codes are stored, checked and cleaned up, and why.

## Parts

| Part | Role |
|---|---|
| `Contracts\Otp` (`Support\Otp`, facade `Otp`) | the manager: builders for codes, links, recovery codes and TOTP, and the app registry |
| `Codes\CodeStore` | issues and consumes delivered codes; settings read on every call |
| `Services\OtpService` | the 0.1.x service, now a deprecated subclass of the store |
| `Secrets\SecretManager`, `Algorithms\*` | authenticator secrets, HOTP and TOTP, and the replay guard |
| `Recovery\RecoveryCodes`, `Links\MagicLinks` | recovery codes and signed links |
| `Delivery\*`, `Limits\*`, `Modes\*` | channels and the outbox, rate limits, and dev and demo mode |
| `Cleanup\Cleaner`, `Doctor\Doctor` | pruning and the setup checks |
| `Rules\*`, `Http\*`, `resources/` | rules, form requests, Blade components and the browser module |

The package is built for Laravel and takes Laravel's own contracts in constructors. It uses no facade or helper inside its classes, except the facade itself. The bare `otp` container key is a deprecated alias of `laranail.otp`.

## Why the manager is thin

Every storage and checking rule lives in a small class that can be tested alone; the manager and its builders only assemble inputs. Builders are immutable, so a shared one is safe under Octane, and no value derived from a request or user is held in a singleton.

## Why each secret has the storage it has

| Thing | Stored as | Why |
|---|---|---|
| delivered code | keyed HMAC of identifier and code | the plain code is shown once; a dump cannot reveal it |
| magic-link token | keyed HMAC under a keyed-hash identifier | neither token nor subject in clear |
| recovery code | keyed HMAC, optionally an encrypted copy | `reversible` lets unused codes be shown again |
| authenticator secret | encrypted with the application key | it must be readable to compute codes, so it is encrypted, not hashed |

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

`php artisan laranail::otp.prune` removes expired codes and links, spent recovery codes and abandoned enrolments (see [Cleanup](tools/cleanup.md)). The `Otp` model is still `Prunable`, so `model:prune` works as in 0.1.x.

---

[← Docs index](../README.md#documentation)
