@props(['label', 'value'])

<div {{ $attributes->merge(['class' => 'stat']) }}>
    <dt>{{ $label }}</dt>
    <dd>{{ number_format($value) }}</dd>
</div>
