@props(['name', 'label', 'options', 'value' => null, 'placeholder' => 'Choose an option'])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    $selected = (string) old($key, $value);
@endphp

<div class="flex flex-col gap-1">
    <label for="{{ $id }}" class="font-medium">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->class([
            'w-full rounded-md border bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-brand',
            'border-red-600' => $errors->has($key),
            'border-stone-400' => ! $errors->has($key),
        ]) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    <x-field-error :name="$key" :id="$id" />
</div>
