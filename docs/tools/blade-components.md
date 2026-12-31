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
| `length` | `laranail.otp.length` | characters, any whole number from 1 (4, 6, 8, 9, 12…); also the `maxlength`. Follows the config unless set |
| `type` | from `laranail.otp.characters` | `numeric`, `alpha` (letters), `alphanumeric` or `crockford` (base32 without I, L, O, U; O reads as 0, I and L as 1). Sets the keyboard and the accepted characters |
| `case` | `upper` (`preserve` for `numeric`) | `upper`, `lower` or `preserve`: typed and pasted letters are converted as they go |
| `variant` | `segmented` | `segmented` (one cell each), `single`, `masked` (a password field), `grouped` |
| `groups`, `separator` | none, space | group size and separator for `grouped`; on `segmented`, `groups` leaves a wider gap between blocks of cells (`3` gives `123  456`) |
| `size` | `md` | `sm`, `md` or `lg` |
| `theme` | `outline` | `outline`, `filled`, `underline`, `pill`, `joined` (one divided box) or `keycap` (raised keys that drop in) |
| `fill` | off | Stretch the cells across the container instead of stopping at the cell size |
| `placeholder` | none | A muted character shown in empty cells (`0`, `-`, `·`) |
| `mask` | off | Hide typed characters (password fields); the value is untouched |
| `reveal` | off | With `mask`, add a Show code / Hide code toggle |
| `live` | off | Add a status line under the field: waiting, `2 of 6 entered`, complete |
| `gate` | off | Keep the form's `data-otp-submit` button disabled until the code is complete |
| `messages` | defaults | Reword or translate the status line and reveal labels (`idle`, `typing`, `complete`, `submitting`, `show`, `hide`) |
| `disabled`, `readonly` | off | Dim the field and stop input, or show a fixed value |
| `accent` | browser accent | a CSS colour for the focus ring and typed cells, such as `#7c3aed`; `url()` and other non-colour functions are refused |
| `autosubmit` | off | submit the form when the code is complete |
| `label`, `error`, `value` | none | label text, error message, prefilled value |
| `hint` | none | help text, linked to the field with `aria-describedby` |
| `engine` | `vanilla` | `vanilla` or `alpine`; see [the Alpine engine](javascript.md#the-alpine-engine) |

An unknown `variant`, `type`, `case`, `size`, `theme` or `engine`, or an `accent` that is not a CSS colour, throws. The group is labelled by the label, the field points at the error with `aria-describedby`, the error sits in a polite live region, and the field carries `autocomplete="one-time-code"`.

## Recipes from the usual examples

```blade
{{-- Stripe style: two groups with a dash --}}
<x-laranail-otp::input name="code" :groups="3" separator="–" />

{{-- A PIN --}}
<x-laranail-otp::input name="pin" :length="4" mask reveal />

{{-- One divided box, full width, with a placeholder --}}
<x-laranail-otp::input name="code" theme="joined" fill placeholder="0" />

{{-- A whole verification form: status line, gated button, resend that clears the field --}}
<x-laranail-otp::form action="/verify" resend="/resend" gate live :input="['groups' => 3, 'separator' => '–']" />
```

`resend` also clears the field and returns the focus to the first cell, so a retry does not lose the person's place.

## Restyling with no effort

The stylesheet inherits your text colour, font and dark mode, because every colour is derived from
`currentColor`. Nothing needs setting for it to look right on a light page, a dark page or a coloured
card. Cells shrink to fit a narrow screen, so a nine-character code never overflows a phone.

Pick a look with props, or set it once for every input:

```blade
<x-laranail-otp::input theme="filled" size="lg" accent="#7c3aed" :length="8" type="alphanumeric" />
```

```dotenv
OTP_THEME=underline
OTP_SIZE=sm
```

To go further, set a custom property on any ancestor, such as `.auth-card { --otp-radius: 999px; --otp-gap: 1rem; }`.
The full token list sits at the top of `otp.css`; the main ones are `--otp-accent`, `--otp-cell-size`,
`--otp-font-size`, `--otp-gap`, `--otp-group-gap`, `--otp-radius`, `--otp-border-color`, `--otp-bg`,
`--otp-error` and `--otp-success`. To write your own CSS instead, skip the file and style the hooks
`data-otp-theme`, `data-otp-size`, `data-otp-status`, `.otp-cell[data-filled]` and `.otp-cell[data-otp-group-end]`.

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
