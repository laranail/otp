# Magic links

Signed, expiring, single-use links through `Otp::link()`.

```php
$url = Otp::link()->for($user)->purpose('login')->route('login.link')->expiresIn(15)->url();

$subject = Otp::link()->consume($request);     // the subject once, or null
Otp::link()->revoke($user);                    // kills every outstanding link
```

`consume()` returns `null` for a changed query, an expired signature or row, another purpose, a wrong token or a link already used. A link is opened with one conditional delete, so two requests cannot both succeed. The table holds a keyed hash of the token under a keyed-hash identifier, so neither token nor subject is stored in clear.

The route is yours and no setting is needed; the lifetime is an argument. The package sends no mail for a link: put the URL in your own message.

> A mail scanner that prefetches links will use one up. Where that matters, send the link to a page that asks for a click and consume on its POST.

---

[← Docs index](../../README.md#documentation)
