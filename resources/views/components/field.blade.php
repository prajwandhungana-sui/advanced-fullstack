@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id = str_replace('.', '-', $key);
    $describedBy = collect([
        $hint ? "{$id}-hint" : null,
        $errors->has($key) ? "{$id}-error" : null,
    ])->filter()->implode(' ');
    $inputAttributes = $attributes->class([
        'w-full rounded-md border bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-brand',
        'border-red-600' => $errors->has($key),
        'border-stone-400' => ! $errors->has($key),
    ])->merge(array_filter([
        'id' => $id,
        'name' => $name,
        'aria-describedby' => $describedBy,
        'aria-invalid' => $errors->has($key) ? 'true' : null,
    ]));
@endphp

<div class="flex flex-col gap-1">
    <label for="{{ $id }}" class="font-medium">{{ $label }}</label>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-stone-600">{{ $hint }}</p>
    @endif

    @if ($type === 'textarea')
        <textarea rows="6" {{ $inputAttributes }}>{{ old($key, $value) }}</textarea>
    @elseif ($type === 'password')
        <input type="password" {{ $inputAttributes }}>
    @else
        <input type="{{ $type }}" value="{{ old($key, $value) }}" {{ $inputAttributes }}>
    @endif

    <x-field-error :name="$key" :id="$id" />
</div>
