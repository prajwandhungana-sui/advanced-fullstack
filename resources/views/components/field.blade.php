@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null])

@php
    $describedBy = collect([
        $hint ? "{$name}-hint" : null,
        $errors->has($name) ? "{$name}-error" : null,
    ])->filter()->implode(' ');
@endphp

<div class="flex flex-col gap-1">
    <label for="{{ $name }}" class="font-medium">{{ $label }}</label>

    @if ($hint)
        <p id="{{ $name }}-hint" class="text-sm text-stone-600">{{ $hint }}</p>
    @endif

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->class([
            'w-full rounded-md border bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-brand',
            'border-red-600' => $errors->has($name),
            'border-stone-400' => ! $errors->has($name),
        ]) }}
    >

    <x-field-error :name="$name" />
</div>
