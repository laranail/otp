# Doctor command

`php artisan laranail::otp.doctor` runs eight checks for setup mistakes that fail late and quietly. It reads configuration and the local database only: no network, no mail, no code issued.

| Check | Level | Finds |
|---|---|---|
| `app-key` | fail | `app.key` empty, so authenticator secrets cannot be encrypted or read |
| `tables` | fail | a table the package would use is missing (a table you set `migrate` to `false` for is skipped) |
| `mode` | warn | dev or demo mode requested where `laranail.otp.mode.environments` does not allow it |
| `cache` | warn | the default cache store uses the `array` or `null` driver, which forgets limits, lockouts and replay protection between requests |
| `channels` | warn | no delivery channel is registered; reported as `log-channel` when the log channel is on, because it writes codes to the log |
| `prune` | warn | rows are ready to prune and nothing is scheduled to remove them |
| `settings` | warn | codes shorter than 6 characters, or `max_attempts` below 1 |
| `limits` | warn | rate limits are switched off |

The last line reads `8 checks, N problems.`, so a clean result can be told from a run that checked nothing. The command exits non-zero for a failure, and with `--strict` for a warning too, which suits a deploy step:

```bash
php artisan laranail::otp.doctor --strict
```

To clear the `prune` warning, set `OTP_CLEANUP_SCHEDULE=true` or schedule `laranail::otp.prune` yourself; see [Cleanup](../configuration.md#cleanup).

---

[← Docs index](../../README.md#documentation)
