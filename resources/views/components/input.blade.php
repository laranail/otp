{{--
    laranail/otp: the code field.

    A real <input> that submits without JavaScript. The module (assets/js/otp.js) enhances it in place:
    segmented cells, grouping, paste, WebOTP and auto-submit. Markup is unstyled; hooks are data-otp-*
    attributes and the custom properties documented in otp.css.
--}}
@props([
    'name' => 'code',
    'id' => null,
    'length' => 6,
    'type' => 'numeric',
    'variant' => 'segmented',
    'value' => null,
    'label' => null,
    'error' => null,
    'hint' => null,
    'groups' => null,
    'separator' => ' ',
    'autosubmit' => false,
    'autofocus' => false,
])
@php
    if (! in_array($variant, ['segmented', 'single', 'masked', 'grouped'], true)) {
        throw new InvalidArgumentException("Unknown OTP input variant [{$variant}]. Use segmented, single, masked or grouped.");
    }

    if (! in_array($type, ['numeric', 'alphanumeric'], true)) {
        throw new InvalidArgumentException("Unknown OTP input type [{$type}]. Use numeric or alphanumeric.");
    }

    $id ??= 'otp-' . $name;
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-error' : ''));
@endphp
<div {{ $attributes->merge(['class' => 'otp-input'])->only('class') }}
     role="group"
     @if ($label) aria-labelledby="{{ $id }}-label" @endif
     data-otp-input
     data-otp-variant="{{ $variant }}"
     data-otp-type="{{ $type }}"
     data-otp-length="{{ $length }}"
     @if ($groups) data-otp-groups="{{ $groups }}" data-otp-separator="{{ $separator }}" @endif
     @if ($autosubmit) data-otp-autosubmit @endif>
    @if ($label)
        <label id="{{ $id }}-label" for="{{ $id }}" class="otp-label">{{ $label }}</label>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="otp-hint">{{ $hint }}</p>
    @endif
    <input {{ $attributes->except('class')->merge([
            'type' => $variant === 'masked' ? 'password' : 'text',
            'id' => $id,
            'name' => $name,
            'value' => $value,
            'inputmode' => $type === 'numeric' ? 'numeric' : 'text',
            'autocomplete' => 'one-time-code',
            'maxlength' => $length,
            'autocapitalize' => 'off',
            'spellcheck' => 'false',
        ]) }}
        data-otp-field
        @if ($autofocus) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        required>
    <p id="{{ $id }}-error" class="otp-error" aria-live="polite" data-otp-error>@if ($error){{ $error }}@endif</p>
</div>
