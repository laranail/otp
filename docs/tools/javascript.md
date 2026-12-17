# JavaScript module

`otp.js` is a dependency-free ES module (the Alpine plugin, `otp.alpine.js`, is a second file beside it) that enhances the Blade components in place. Without it every form still submits.

```html
<link rel="stylesheet" href="/vendor/laranail/otp/css/otp.css">
<script type="module" src="/vendor/laranail/otp/js/otp.js" data-otp-auto></script>
```

`data-otp-auto` mounts every `[data-otp-input]`, `[data-otp-resend]` and `[data-otp-recovery]` on load, with no inline script, so a strict content security policy needs nothing extra. To mount by hand:

```js
import { mountOtpInput, mountOtpResend, mountOtpRecovery, mountAll } from '/vendor/laranail/otp/js/otp.js';

const input = mountOtpInput(document.querySelector('[data-otp-input]'));
input.destroy();   // removes the cells, listeners and any pending WebOTP request
```

## What it does

- Segmented cells with arrow, Home, End and Backspace movement, and a whole code pasted or autofilled into any cell spread across them.
- Spaces and hyphens are removed and characters outside the type are ignored; case is kept, because the server reads it.
- `grouped` shows `123-456` while the form still receives what was typed (the server strips separators).
- WebOTP (`navigator.credentials.get({ otp: { transport: ['sms'] } })`) where the browser has it, aborted on `destroy()`.
- `autosubmit` submits once. The field then ignores typing until the page reloads or `reset()` is called.
- The resend button is disabled for the seeded seconds and counts down; recovery codes copy and download.

## Events

Dispatched on the mounted element and bubbling: `otp:change`, `otp:complete`, `otp:error` (detail `{ value, status }`) and `otp:resend`. Alpine, Livewire and plain scripts can listen.

## The Alpine engine

For an application that already runs Alpine, `<x-laranail-otp::input engine="alpine">` (or
`OTP_ENGINE=alpine`) renders directives instead of `data-otp-input`, so `otp.js` never mounts it. Alpine is
supplied by the application and the plugin registers `laranailOtp`:

```js
import Alpine from 'alpinejs';
import otpAlpine from '/vendor/laranail/otp/js/otp.alpine.js';

Alpine.plugin(otpAlpine);
Alpine.start();
```

It drives the same controller as `otp.js`, so paste, grouping, auto-submit and the `otp:*` events behave the
same; the browser tests run each scenario through both engines and require identical results. Without Alpine
the field is still a plain `<input>` that submits. Alpine's standard build evaluates directives with
`Function`, so a policy that forbids `unsafe-eval` needs Alpine's CSP build; the vanilla engine needs neither.

## Without the markup

`createOtpController({ length, type, case, value })` (type is `numeric`, `alpha`, `alphanumeric` or `crockford`; case is `upper`, `lower` or `preserve`, upper for anything with letters) is the state machine with no DOM: `input`, `paste`, `backspace`, `clear`, `setValue`, `setStatus`, `reset`, `subscribe`. Status is `idle`, `typing`, `complete`, `submitting` or `error`.

## Tests

`npm install` then `npm test` runs the Node test runner over the controller and, with jsdom, the mount layer. Neither is a runtime dependency, and the lock file is not tracked.

---

[← Docs index](../../README.md#documentation)
