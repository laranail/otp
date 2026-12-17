{{--
    laranail/otp: the code field, driven by Alpine instead of otp.js.

    The same real <input> and the same data-otp-* hooks as the vanilla engine, plus x-data="laranailOtp(...)"
    from the plugin in assets/js/otp.alpine.js. Without Alpine it is still a plain field that submits.
    Reached through `input` with engine="alpine"; call it directly only to skip that switch.
--}}
@props(['name' => 'code', 'id' => null, 'length' => 6, 'type' => 'numeric', 'case' => null, 'size' => null, 'theme' => null, 'accent' => null, 'variant' => 'segmented', 'value' => null, 'label' => null, 'error' => null, 'hint' => null, 'groups' => null, 'separator' => ' ', 'autosubmit' => false, 'autofocus' => false])
@php
    $id ??= 'otp-' . $name;
    $case ??= $type === 'numeric' ? 'preserve' : 'upper';
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-error' : ''));
    $options = ['length' => (int) $length, 'type' => $type, 'variant' => $variant, 'groups' => (int) $groups, 'separator' => $separator, 'autosubmit' => (bool) $autosubmit, 'autofocus' => (bool) $autofocus, 'error' => (bool) $error, 'value' => (string) $value, 'case' => $case];
@endphp
<div {{ $attributes->merge(['class' => 'otp-input'])->only('class') }}
     role="group"
     @if ($label) aria-labelledby="{{ $id }}-label" @endif
     data-otp-alpine
     data-otp-variant="{{ $variant }}"
     data-otp-type="{{ $type }}"
     data-otp-length="{{ $length }}"
     data-otp-case="{{ $case }}"
     @if ($size) data-otp-size="{{ $size }}" @endif
     @if ($theme) data-otp-theme="{{ $theme }}" @endif
     style="--otp-length: {{ (int) $length }}@if ($accent); --otp-accent: {{ $accent }}@endif"
     @if ($groups) data-otp-groups="{{ $groups }}" data-otp-separator="{{ $separator }}" @endif
     x-data="laranailOtp({{ Illuminate\Support\Js::from($options) }})"
     x-bind:data-otp-status="status">
    @if ($label)
        <label id="{{ $id }}-label" for="{{ $id }}" class="otp-label">{{ $label }}</label>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="otp-hint">{{ $hint }}</p>
    @endif
    @if ($variant === 'segmented')
        <div class="otp-cells" data-otp-cells>
            <template x-for="(cell, i) in cells" x-bind:key="i">
                <input type="text" class="otp-cell" data-otp-cell spellcheck="false"
                       x-bind:autocapitalize="autocapitalize"
                       x-bind:data-filled="cell !== '' ? '' : null"
                       x-bind:data-otp-group-end="groupEnd(i) ? '' : null"
                       x-bind:inputmode="inputmode"
                       x-bind:autocomplete="i === 0 ? 'one-time-code' : 'off'"
                       x-bind:aria-label="noun + ' ' + (i + 1) + ' of ' + length"
                       x-bind:aria-invalid="status === 'error' ? 'true' : null"
                       x-bind:value="cell"
                       x-on:input="cellInput(i, $event.target)"
                       x-on:paste="cellPaste($event)"
                       x-on:keydown="cellKey(i, $event)"
                       x-on:focus="$event.target.select()">
            </template>
        </div>
    @endif
    <input {{ $attributes->except('class')->merge([
            'type' => $variant === 'masked' ? 'password' : 'text',
            'id' => $id,
            'name' => $name,
            'value' => $value,
            'inputmode' => $type === 'numeric' ? 'numeric' : 'text',
            'autocomplete' => 'one-time-code',
            'maxlength' => $length,
            'autocapitalize' => $type === 'numeric' ? 'off' : 'characters',
            'spellcheck' => 'false',
        ]) }}
        data-otp-field
        @if ($variant === 'segmented')
            x-bind:hidden="true"
            x-bind:value="value"
        @else
            x-bind:value="display"
            x-on:input="fieldInput($event.target)"
        @endif
        @if ($autofocus) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        required>
    <p id="{{ $id }}-error" class="otp-error" aria-live="polite" data-otp-error>@if ($error){{ $error }}@endif</p>
</div>
