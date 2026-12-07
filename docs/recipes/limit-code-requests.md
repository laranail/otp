# Limit code requests

The attempt limit protects each code; a request limit stops a guesser asking for endless new ones.

```php
use Illuminate\Support\Facades\RateLimiter;
use Simtabi\Laranail\Otp\Facades\Otp;

$key = 'otp-send:' . $request->ip();

if (RateLimiter::tooManyAttempts($key, maxAttempts: 3)) {
    abort(429);
}

RateLimiter::hit($key, decaySeconds: 600);

$otp = Otp::generate($request->input('email'));
```

See [Configuration](../configuration.md) for the attempt limit on each code.

---

[← Docs index](../../README.md#documentation)
