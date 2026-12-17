{{-- laranail/otp: links otp.css once it is published (`vendor:publish --tag=laranail::otp-assets`), and renders nothing before. --}}
@if (file_exists(public_path('vendor/laranail/otp/css/otp.css')))
    <link rel="stylesheet" href="{{ asset('vendor/laranail/otp/css/otp.css') }}" {{ $attributes }}>
@endif
