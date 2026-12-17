{{-- laranail/otp: a labelled code field with a hint and an error, in one block. The unit a preset wraps. --}}
@props(['variant' => 'segmented'])
<div class="otp-field">
    @if ($variant === 'grouped')
        <x-laranail-otp::input.grouped {{ $attributes }} />
    @else
        <x-laranail-otp::input :variant="$variant" {{ $attributes }} />
    @endif
    {{ $slot }}
</div>
