@props(['label', 'value'])

<div {{ $attributes->merge(['class' => 'flex flex-col-reverse justify-end gap-1 rounded-lg border border-stone-200 bg-white p-5']) }}>
    <dt class="text-stone-600">{{ $label }}</dt>
    <dd class="text-3xl font-semibold">{{ number_format($value) }}</dd>
</div>
