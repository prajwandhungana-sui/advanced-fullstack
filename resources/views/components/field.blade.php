@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    // A changed form can send a list instead of text, which cannot be shown again.
    $current = is_array(old($key)) ? $value : old($key, $value);
    $describedBy = collect([
        $hint ? "{$id}-hint" : null,
        $errors->has($key) ? "{$id}-error" : null,
    ])->filter()->implode(' ');
    $inputAttributes = $attributes->class('field__control')->merge(array_filter([
        'id' => $id,
        'name' => $name,
        'aria-describedby' => $describedBy,
        'aria-invalid' => $errors->has($key) ? 'true' : null,
    ]));
@endphp

<div class="field">
    <label for="{{ $id }}" class="field__label">{{ $label }}</label>

    @if ($hint)
        <p id="{{ $id }}-hint" class="field__hint">{{ $hint }}</p>
    @endif

    @if ($type === 'textarea')
        <textarea {{ $inputAttributes->merge(['rows' => 6]) }}>{{ $current }}</textarea>
    @elseif ($type === 'password')
        <input type="password" {{ $inputAttributes }}>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $inputAttributes }}>
    @endif

    <x-field-error :name="$key" :id="$id" />
</div>
