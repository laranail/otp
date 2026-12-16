{{-- laranail/otp: recovery codes, shown once. Copy and download are wired by otp.js and are inert without it. --}}
@props(['codes', 'filename' => 'recovery-codes.txt'])
<div {{ $attributes->merge(['class' => 'otp-recovery']) }} data-otp-recovery data-otp-filename="{{ $filename }}">
    <ol class="otp-recovery-list">
        @foreach ($codes as $code)
            <li><code>{{ $code }}</code></li>
        @endforeach
    </ol>
    <button type="button" data-otp-copy>Copy codes</button>
    <button type="button" data-otp-download>Download codes</button>
    <span aria-live="polite" data-otp-recovery-status></span>
</div>
