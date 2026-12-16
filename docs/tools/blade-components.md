# Blade components

Six headless components under the `laranail-otp` prefix (`<x-laranail-otp::input />`, views in the `laranail/otp` namespace). The markup is semantic and unstyled, works without JavaScript, and merges the caller's `class` and attributes.

| Component | Does |
|---|---|
| `input` | the code field: a real `<input>` named `name`, with a label, an error and a live region |
| `form` | a verify form: field, submit, optional resend, CSRF |
| `resend` | resend button with a server-seeded countdown (`retry-after` seconds) |
| `qr` | the setup key grouped for reading, the `otpauth://` link, and an image you render |
| `recovery-codes` | the codes in a list, with copy and download buttons |
| `challenge` | the sign-in step: a code field, and a recovery code one disclosure away |

## The input

```blade
<x-laranail-otp::input name="code" label="Enter your code" :length="6" autosubmit :error="$errors->first('code')" />
```

| Prop | Default | Meaning |
|---|---|---|
| `name`, `id` | `code`, `otp-{name}` | field name and id |
| `length` | `6` | characters; also the `maxlength` |
| `type` | `numeric` | `numeric` or `alphanumeric` (keyboard and accepted characters) |
| `variant` | `segmented` | `segmented` (one cell each), `single`, `masked` (a password field), `grouped` |
| `groups`, `separator` | none, space | group size and separator for `grouped` |
| `autosubmit` | off | submit the form when the code is complete |
| `label`, `error`, `value` | none | label text, error message, prefilled value |

An unknown `variant` or `type` throws. The group is labelled by the label, the field points at the error with `aria-describedby`, the error sits in a polite live region, and the field carries `autocomplete="one-time-code"`.

## Styling

Hooks are `data-otp-*` attributes and these custom properties: `--otp-gap`, `--otp-cell-size`, `--otp-radius`, `--otp-border`, `--otp-focus`, `--otp-error`. `otp.css` supplies neutral defaults (load it or skip it). Errors are shown by message and border width, never by colour alone, and a code always reads left to right.

## The setup image

The package draws no QR code. Render one with the library you already use and pass it in; it is output as given, so pass only markup you generated.

```blade
<x-laranail-otp::qr :secret="$secret->key()->base32()" :uri="$uri" :svg="$svg" />
```

## Publishing the assets

```bash
php artisan vendor:publish --tag=laranail::otp-assets
```

This copies `css/otp.css` and `js/otp.js` to `public/vendor/laranail/otp/`. See [the JavaScript module](javascript.md).

---

[← Docs index](../../README.md#documentation)
