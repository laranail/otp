# Delivery channels

A channel carries a code to a destination. `Otp::code()->via('mail')->to($address)->send()` looks the channel up by name in the registry.

| Channel | Registered | Carries |
|---|---|---|
| `mail` | when `illuminate/notifications` is installed | a notification with the code |
| `log` | when `OTP_DELIVERY_LOG=true` | the code itself, written to the log: development only |

Register your own (SMS, WhatsApp, chat) by implementing `Contracts\Channel`, one method taking a `Delivery\Message`, and adding it to the registry from a service provider:

```php
$this->app->make(\Simtabi\Laranail\Otp\Contracts\ChannelRegistry::class)->register('sms', new SmsChannel);
```

A `Message` shows only a masked destination (`a***@example.com`) in logs and `IssuedCode::destinationHint`; its debug output never holds the code. If a channel throws, the code is forgotten and `CodeDeliveryFailed` is dispatched with a failure classification, not the destination.

In dev and demo mode nothing reaches a channel: the message is captured in an `ArrayChannel` outbox. See [Dev and demo mode](dev-and-demo-mode.md).

---

[← Docs index](../../README.md#documentation)
