@props([
    'name',
    'label',
    'bag' => 'default',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'autocomplete' => null,
    'placeholder' => null,
    'inputmode' => null,
    'maxlength' => null,
    'textarea' => false,
    'rows' => 3,
])

@php
    $error = $errors->getBag($bag)->first($name);
    $id = $bag . '-' . $name;
    $current = $type === 'password' ? '' : old($name, $value);
@endphp

<div class="field {{ $error ? 'has-error' : '' }}">

    <label for="{{ $id }}">
        {{ $label }}
        @unless ($required)
            <span class="optional">(optional)</span>
        @endunless
    </label>

    @if ($textarea)
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($maxlength) maxlength="{{ $maxlength }}" @endif
            @if ($required) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        >{{ $current }}</textarea>
    @else
        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            value="{{ $current }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($inputmode) inputmode="{{ $inputmode }}" @endif
            @if ($maxlength) maxlength="{{ $maxlength }}" @endif
            @if ($required) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        >
    @endif

    @if ($error)
        <span class="field-error" id="{{ $id }}-error" role="alert">{{ $error }}</span>
    @endif

</div>
