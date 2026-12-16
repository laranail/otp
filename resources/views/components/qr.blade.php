{{--
    laranail/otp: authenticator setup. Shows the setup key grouped for reading and the otpauth:// link. The package
    draws no QR itself: pass an image the application rendered (any QR library) as :svg, which is output as given,
    so only pass markup you generated.
--}}
@props(['secret', 'uri', 'svg' => null, 'groupSize' => 4])
<figure {{ $attributes->merge(['class' => 'otp-qr']) }} data-otp-qr>
    @if ($svg)
        <div class="otp-qr-image" role="img" aria-label="QR code for your authenticator app">{!! $svg !!}</div>
    @endif
    <figcaption>
        <p>Cannot scan the code? Enter this key in your authenticator app.</p>
        <code class="otp-secret" data-otp-secret>{{ trim(chunk_split((string) $secret, (int) $groupSize, ' ')) }}</code>
        <p><a href="{{ $uri }}" data-otp-uri>{{ $uri }}</a></p>
    </figcaption>
</figure>
