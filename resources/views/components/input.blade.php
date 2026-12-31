{{--
    laranail/otp: the code field.

    A real <input> that submits without JavaScript. The module (assets/js/otp.js) enhances it in place:
    segmented cells, grouping, paste, WebOTP and auto-submit. Markup is unstyled; hooks are data-otp-*
    attributes and the custom properties documented in otp.css.
--}}
@props([
    'name' => 'code',
    'id' => null,
    'length' => null,
    'type' => null,
    'variant' => 'segmented',
    'value' => null,
    'label' => null,
    'error' => null,
    'hint' => null,
    'engine' => null,
    'case' => null,
    'fill' => false,
    'mask' => false,
    'reveal' => false,
    'live' => false,
    'gate' => false,
    'messages' => [],
    'size' => null,
    'theme' => null,
    'accent' => null,
    'groups' => null,
    'separator' => ' ',
    'autosubmit' => false,
    'autofocus' => false,
])
@php
    if (! in_array($variant, ['segmented', 'single', 'masked', 'grouped'], true)) {
        throw new InvalidArgumentException("Unknown OTP input variant [{$variant}]. Use segmented, single, masked or grouped.");
    }

    // The field follows the codes the package issues: length and characters come from the config unless set here.
    $length ??= (int) config('laranail.otp.length', 6);

    if ($type === null) {
        $characters = (string) config('laranail.otp.characters', 'numeric');
        $type = match (true) {
            $characters === 'crockford' => 'crockford',
            $characters === 'numeric', ctype_digit($characters) => 'numeric',
            default => 'alphanumeric',
        };
    }

    if (! in_array($type, ['numeric', 'alpha', 'alphanumeric', 'crockford'], true)) {
        throw new InvalidArgumentException("Unknown OTP input type [{$type}]. Use numeric, alpha, alphanumeric or crockford.");
    }

    if ((int) $length < 1) {
        throw new InvalidArgumentException("OTP input length must be a positive integer, got [{$length}].");
    }

    $case ??= $type === 'numeric' ? 'preserve' : 'upper';
    $size ??= config('laranail.otp.ui.size', 'md');
    $theme ??= config('laranail.otp.ui.theme', 'outline');

    if (! in_array($case, ['upper', 'lower', 'preserve'], true)) {
        throw new InvalidArgumentException("Unknown OTP input case [{$case}]. Use upper, lower or preserve.");
    }

    if (! in_array($size, ['sm', 'md', 'lg'], true)) {
        throw new InvalidArgumentException("Unknown OTP input size [{$size}]. Use sm, md or lg.");
    }

    if (! in_array($theme, ['outline', 'filled', 'underline', 'pill', 'joined', 'keycap'], true)) {
        throw new InvalidArgumentException("Unknown OTP input theme [{$theme}]. Use outline, filled, underline, pill, joined or keycap.");
    }

    // A colour only: it is written into a style attribute, so anything that is not one is refused.
    if ($accent !== null && ! \Simtabi\Laranail\Otp\Support\CssColour::accepts((string) $accent)) {
        throw new InvalidArgumentException("OTP input accent [{$accent}] is not a CSS colour.");
    }

    $engine ??= config('laranail.otp.ui.engine', 'vanilla');

    if (! in_array($engine, ['vanilla', 'alpine'], true)) {
        throw new InvalidArgumentException("Unknown OTP engine [{$engine}]. Use vanilla or alpine.");
    }

    // Status lines, and the labels of the reveal button. Pass `messages` to translate or reword any of them.
    $messages = array_merge([
        'idle'       => 'Waiting for a code.',
        'typing'     => ':count of :length entered.',
        'complete'   => 'Code complete.',
        'submitting' => 'Checking the code…',
        'show'       => 'Show code',
        'hide'       => 'Hide code',
    ], $messages);

    $id ??= 'otp-' . $name;
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-error' : ''));
@endphp
@if ($engine === 'alpine')
<x-laranail-otp::input.alpine :name="$name" :id="$id" :length="$length" :type="$type" :case="$case" :fill="$fill" :mask="$mask" :reveal="$reveal" :live="$live" :gate="$gate" :messages="$messages" :size="$size" :theme="$theme" :accent="$accent" :variant="$variant" :value="$value" :label="$label" :error="$error" :hint="$hint" :groups="$groups" :separator="$separator" :autosubmit="$autosubmit" :autofocus="$autofocus" {{ $attributes }} />
@else
<div {{ $attributes->merge(['class' => 'otp-input'])->only('class') }}
     role="group"
     @if ($label) aria-labelledby="{{ $id }}-label" @endif
     data-otp-input
     data-otp-variant="{{ $variant }}"
     data-otp-type="{{ $type }}"
     data-otp-length="{{ $length }}"
     data-otp-case="{{ $case }}"
     @if ($fill) data-otp-fill @endif
     @if ($mask) data-otp-mask @endif
     @if ($reveal) data-otp-reveal @endif
     @if ($gate) data-otp-gate @endif
     @if ($live || $reveal) data-otp-messages="{{ json_encode($messages, JSON_UNESCAPED_UNICODE) }}" @endif
     data-otp-size="{{ $size }}"
     data-otp-theme="{{ $theme }}"
     style="--otp-length: {{ (int) $length }}@if ($accent); --otp-accent: {{ $accent }}@endif"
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
            'autocapitalize' => $type === 'numeric' ? 'off' : 'characters',
            'spellcheck' => 'false',
        ]) }}
        data-otp-field
        @if ($autofocus) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        required>
    @if ($live)
        <p class="otp-status" aria-live="polite" data-otp-status-text>{{ $error ? '' : $messages['idle'] }}</p>
    @endif
    <p id="{{ $id }}-error" class="otp-error" aria-live="polite" data-otp-error>@if ($error){{ $error }}@endif</p>
</div>
@endif
