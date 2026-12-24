@props(['title'])

<div {{ $attributes->merge(['class' => 'empty']) }}>
    <h2 class="text-2xl">{{ $title }}</h2>
    {{ $slot }}
</div>
