{{-- laranail/otp: a complete verify form: field, error, submit and an optional resend. --}}
@props(['action', 'method' => 'POST', 'name' => 'code', 'resend' => null, 'retryAfter' => 0, 'submit' => 'Verify', 'error' => null, 'length' => 6, 'type' => 'numeric', 'label' => 'Enter your code'])
<form {{ $attributes->merge(['class' => 'otp-form']) }} action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}">
    @if (strtoupper($method) !== 'GET')
        @csrf
    @endif
    <x-laranail-otp::input :name="$name" :length="$length" :type="$type" :label="$label" :error="$error" autosubmit />
    {{ $slot }}
    <button type="submit">{{ $submit }}</button>
    @if ($resend)
        <x-laranail-otp::resend :action="$resend" :retry-after="$retryAfter" />
    @endif
</form>
