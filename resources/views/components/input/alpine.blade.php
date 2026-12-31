{{--
    laranail/otp: the code field, driven by Alpine instead of otp.js.

    The same real <input> and the same data-otp-* hooks as the vanilla engine, plus x-data="laranailOtp(...)"
    from the plugin in assets/js/otp.alpine.js. Without Alpine it is still a plain field that submits.
    Reached through `input` with engine="alpine"; call it directly only to skip that switch.
--}}
@props(['name' => 'code', 'id' => null, 'length' => 6, 'type' => 'numeric', 'case' => null, 'fill' => false, 'mask' => false, 'reveal' => false, 'live' => false, 'gate' => false, 'messages' => [], 'size' => null, 'theme' => null, 'accent' => null, 'variant' => 'segmented', 'value' => null, 'label' => null, 'error' => null, 'hint' => null, 'groups' => null, 'separator' => ' ', 'autosubmit' => false, 'autofocus' => false])
@php
    // Checked here too: this component can be used on its own.
    if ($accent !== null && ! \Simtabi\Laranail\Otp\Support\CssColour::accepts((string) $accent)) {
        throw new \InvalidArgumentException("OTP input accent [{$accent}] is not a CSS colour.");
    }
@endphp
@php
    $id ??= 'otp-' . $name;
    $case ??= $type === 'numeric' ? 'preserve' : 'upper';
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-error' : ''));
    $options = ['length' => (int) $length, 'type' => $type, 'variant' => $variant, 'groups' => (int) $groups, 'separator' => $separator, 'autosubmit' => (bool) $autosubmit, 'autofocus' => (bool) $autofocus, 'error' => (bool) $error, 'value' => (string) $value, 'case' => $case, 'mask' => (bool) $mask, 'messages' => $messages, 'gate' => (bool) $gate];
@endphp
<div {{ $attributes->merge(['class' => 'otp-input'])->only('class') }}
     role="group"
     @if ($label) aria-labelledby="{{ $id }}-label" @endif
     data-otp-alpine
     data-otp-variant="{{ $variant }}"
     data-otp-type="{{ $type }}"
     data-otp-length="{{ $length }}"
     data-otp-case="{{ $case }}"
     @if ($fill) data-otp-fill @endif
     @if ($mask) data-otp-mask @endif
     @if ($reveal) data-otp-reveal @endif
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
                <span class="otp-slot">
                <input x-bind:type="cellType()" class="otp-cell" data-otp-cell spellcheck="false" placeholder="{{ $attributes->get('placeholder') ? mb_substr((string) $attributes->get('placeholder'), 0, 1) : '' }}"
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
                       @if ($attributes->has('disabled')) disabled @endif
                       @if ($attributes->has('readonly')) readonly @endif
                       x-on:focus="$event.target.select()">
                <template x-if="divider && groupEnd(i)"><span class="otp-separator" aria-hidden="true" x-text="mark"></span></template>
                </span>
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
            x-bind:type="cellType()"
            x-on:input="fieldInput($event.target)"
        @endif
        @if ($autofocus) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        required>
    @if ($reveal)
        <button type="button" class="otp-reveal" x-show="masked" x-bind:aria-pressed="revealed ? 'true' : 'false'" x-on:click="revealed = !revealed" x-text="revealed ? hideLabel : showLabel"></button>
    @endif
    @if ($live)
        <p class="otp-status" aria-live="polite" data-otp-status-text x-text="statusText"></p>
    @endif
    <p id="{{ $id }}-error" class="otp-error" aria-live="polite" data-otp-error>@if ($error){{ $error }}@endif</p>
</div>
