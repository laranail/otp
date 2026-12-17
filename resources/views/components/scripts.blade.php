{{-- laranail/otp: loads otp.js once it is published, mounting every component on load (data-otp-auto), and renders nothing before. Pass a nonce for a strict content security policy. --}}
@if (file_exists(public_path('vendor/laranail/otp/js/otp.js')))
    <script type="module" src="{{ asset('vendor/laranail/otp/js/otp.js') }}" data-otp-auto {{ $attributes }}></script>
@endif
