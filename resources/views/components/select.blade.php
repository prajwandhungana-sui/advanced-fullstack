@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Choose an option'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    $selected = (string) (is_array(old($key)) ? $value : old($key, $value));
@endphp

<div class="field">
    <label for="{{ $id }}" class="field__label">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->class('field__control') }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-field-error :name="$key" :id="$id" />
</div>
