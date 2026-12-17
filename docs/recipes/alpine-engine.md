# Use the Alpine engine

Switch the input from `otp.js` to Alpine for one field or for the whole application.

```blade
<x-laranail-otp::input.grouped name="code" label="Your code" engine="alpine" autosubmit />
```

```env
OTP_ENGINE=alpine
```

Register the plugin once, where Alpine starts:

```js
import Alpine from 'alpinejs';
import otpAlpine from '/vendor/laranail/otp/js/otp.alpine.js';

Alpine.plugin(otpAlpine);
Alpine.start();
```

Publish the file first with `php artisan vendor:publish --tag=laranail::otp-assets`. See [the JavaScript
module](../tools/javascript.md#the-alpine-engine) for what both engines share and the content security note.

---

[← Docs index](../../README.md#documentation)
