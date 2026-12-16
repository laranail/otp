# JavaScript module

`otp.js` is a dependency-free ES module that enhances the Blade components in place. Without it every form still submits.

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

## Without the markup

`createOtpController({ length, type, value })` is the state machine with no DOM: `input`, `paste`, `backspace`, `clear`, `setValue`, `setStatus`, `reset`, `subscribe`. Status is `idle`, `typing`, `complete`, `submitting` or `error`.

## Tests

`npm install` then `npm test` runs the Node test runner over the controller and, with jsdom, the mount layer. Neither is a runtime dependency, and the lock file is not tracked.

---

[← Docs index](../../README.md#documentation)
