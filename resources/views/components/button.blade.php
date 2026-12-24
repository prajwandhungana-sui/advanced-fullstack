@props(['href' => null, 'variant' => 'primary'])

@php($classes = $variant === 'primary' ? 'btn' : 'btn btn--'.$variant)

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
