# Dev and demo mode

A sandbox for local work and public demos: nothing reaches a real channel, and a demo can accept one published code.

Set `OTP_MODE` to `dev`, `demo` or `auto` (follow `laranail/demo-mode` when it is installed and active). It is honoured only in the environments listed in `laranail.otp.mode.environments`, and fails closed: anywhere else it reads as `off`, and the [doctor](doctor.md) says why.

| Mode | Delivery | Codes |
|---|---|---|
| `dev` | captured in an outbox | real; `X-Otp-Code` can expose the last one to tests |
| `demo` | captured in an outbox | `OTP_FIXED_CODE` validates for any identifier and consumes nothing |

Pick a fixed code that is published to visitors and protects nothing. Security alerts stay silent in both modes.

## Middleware

| Alias | Effect |
|---|---|
| `laranail-otp-expose` | adds `X-Otp-Mode` in a sandbox, and in `dev` alone `X-Otp-Code` |
| `laranail-otp-mode:dev,demo` | the route answers 404 unless one of the listed modes is active |

```php
Route::get('/dev/outbox', DevInbox::class)->middleware('laranail-otp-mode:dev');
```

Settings: [Configuration](../configuration.md#dev-and-demo-mode).

---

[← Docs index](../../README.md#documentation)
