{{--
    laranail/otp: a complete verify form: field, error, submit and an optional resend.
    `gate` keeps the submit button disabled until the code is complete, `live` adds a status line under the
    field, and `input` takes any other props of the input (theme, groups, separator, placeholder, size...).
    Asking for a new code through the resend button clears the field and returns focus to it.
--}}
@props(['action', 'method' => 'POST', 'name' => 'code', 'resend' => null, 'retryAfter' => 0, 'submit' => 'Verify', 'error' => null, 'length' => 6, 'type' => 'numeric', 'label' => 'Enter your code', 'gate' => false, 'live' => false, 'input' => []])
@php
    // Blade only accepts a variable beginning `$attributes` inside a component tag, hence the name.
    $attributesForInput = new \Illuminate\View\ComponentAttributeBag($input);
@endphp
<form {{ $attributes->merge(['class' => 'otp-form']) }} action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}">
    @if (strtoupper($method) !== 'GET')
        @csrf
    @endif
    <x-laranail-otp::input :name="$name" :length="$length" :type="$type" :label="$label" :error="$error" :gate="$gate" :live="$live" autosubmit {{ $attributesForInput }} />
    {{ $slot }}
    <button type="submit" @if ($gate) data-otp-submit @endif>{{ $submit }}</button>
    @if ($resend)
        <x-laranail-otp::resend :action="$resend" :retry-after="$retryAfter" />
    @endif
</form>
