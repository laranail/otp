# Blade components

Headless components under the `laranail-otp` prefix (`<x-laranail-otp::input />`, views in the `laranail/otp` namespace). The markup is semantic and unstyled, works without JavaScript, and merges the caller's `class` and attributes.

| Component | Does |
|---|---|
| `input` | the code field: a real `<input>` named `name`, with a label, an error and a live region |
| `form` | a verify form: field, submit, optional resend, CSRF |
| `resend` | resend button with a server-seeded countdown (`retry-after` seconds) |
| `qr` | the setup key grouped for reading, the `otpauth://` link, and an image you render |
| `recovery-codes` | the codes in a list, with copy and download buttons |
| `challenge` | the sign-in step: a code field, and a recovery code one disclosure away |
| `input.grouped`, `input.segmented`, `input.single`, `input.masked` | `input` with the look fixed; every `input` prop passes through, and `input.grouped` defaults to groups of three |
| `field` | `input` in an `otp-field` block with a slot below it; the unit an application or preset wraps |
| `styles`, `scripts` | link `otp.css` and `otp.js` once they are published, and render nothing before; `scripts` mounts everything on load, and takes a `nonce` |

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
| `hint` | none | help text, linked to the field with `aria-describedby` |
| `engine` | `vanilla` | `vanilla` or `alpine`; see [the Alpine engine](javascript.md#the-alpine-engine) |

An unknown `variant`, `type` or `engine` throws. The group is labelled by the label, the field points at the error with `aria-describedby`, the error sits in a polite live region, and the field carries `autocomplete="one-time-code"`.

## Extending

Four seams, from the lightest. Every component merges the caller's `class` and attributes, so most
changes are a class. The `--otp-*` custom properties recolour and resize without touching markup. A
wrapper component of your own (the AuthKit preset's `code-input` is one) fixes the look, engine and
classes for an application, and renders `field` or a look component. To own the markup itself,
publish the views:

```bash
php artisan vendor:publish --tag=laranail::otp-views
```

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
