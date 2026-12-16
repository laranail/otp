{{-- laranail/otp: the sign-in challenge. An authenticator code, with a recovery code one disclosure away. --}}
@props(['action', 'name' => 'code', 'recoveryName' => 'recovery_code', 'error' => null, 'recoveryError' => null, 'submit' => 'Continue'])
<form {{ $attributes->merge(['class' => 'otp-challenge']) }} action="{{ $action }}" method="POST" data-otp-challenge>
    @csrf
    <x-laranail-otp::input :name="$name" label="Authentication code" :error="$error" autosubmit />
    <details @if ($recoveryError) open @endif>
        <summary>Use a recovery code</summary>
        <label for="otp-{{ $recoveryName }}">Recovery code</label>
        <input id="otp-{{ $recoveryName }}" name="{{ $recoveryName }}" type="text" autocomplete="off" spellcheck="false" @if ($recoveryError) aria-invalid="true" @endif>
        @if ($recoveryError)<p class="otp-error" aria-live="polite">{{ $recoveryError }}</p>@endif
    </details>
    <button type="submit">{{ $submit }}</button>
</form>
