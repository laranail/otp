# `Otp` model

`Simtabi\Laranail\Otp\Models\Otp`, one row per live code in the `otps` table.

## Columns

| Column | Holds |
|---|---|
| `identifier` | Who the code is for: an email, a phone number, a user id |
| `token` | HMAC-SHA256 of the identifier and the code; hidden from arrays and JSON |
| `attempts` | Wrong codes submitted against it |
| `expires_at` | When it stops validating (immutable datetime) |

## Behaviour

- `active()` scope: rows whose `expires_at` has not passed
- `invalidate()`: deletes the row
- `Prunable`: `model:prune` deletes expired rows

Write codes through `OtpService`, not the model: the service hashes them.

---

[← Docs index](../../README.md#documentation)
