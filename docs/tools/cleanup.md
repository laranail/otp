# Cleanup

`php artisan laranail::otp.prune` removes what is no longer of use, and `--preview` only counts.

| Removed | After |
|---|---|
| codes and magic-link rows expired | `grace_minutes` (60) |
| spent recovery codes | `recovery_days` (30) |
| authenticator enrolments never confirmed | `unconfirmed_hours` (24) |

Live codes, unused recovery codes and confirmed authenticators are never touched. Set `OTP_CLEANUP_SCHEDULE=true` to run it daily through Laravel's scheduler; the [doctor](doctor.md) warns when rows are waiting and nothing is scheduled. Settings: [Configuration](../configuration.md#cleanup). The 0.1.x `model:prune` route for the `Otp` model still works.

---

[← Docs index](../../README.md#documentation)
