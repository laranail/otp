{{-- laranail/otp: resend button. The server seeds the wait, so the countdown never drifts from the real cooldown. --}}
@props(['action', 'retryAfter' => 0, 'label' => 'Send a new code', 'waiting' => 'You can ask for another code in :seconds seconds.'])
<div {{ $attributes->merge(['class' => 'otp-resend']) }} data-otp-resend data-otp-retry-after="{{ (int) $retryAfter }}" data-otp-waiting="{{ $waiting }}">
    <button type="submit" formaction="{{ $action }}" formnovalidate data-otp-resend-button>{{ $label }}</button>
    <span class="otp-countdown" aria-live="polite" data-otp-countdown>@if ($retryAfter > 0){{ str_replace(':seconds', (string) (int) $retryAfter, $waiting) }}@endif</span>
</div>
