{{-- laranail/otp: the grouped look (123 456). `input` with the variant fixed; every input prop passes through. --}}
@props(['groups' => 3, 'separator' => ' '])
<x-laranail-otp::input variant="grouped" :groups="$groups" :separator="$separator" {{ $attributes }} />
