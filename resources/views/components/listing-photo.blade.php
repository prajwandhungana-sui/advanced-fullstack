@props(['listing', 'eager' => false])

{{-- Fills its parent, which reserves the space with aspect-ratio. --}}
@if ($listing->images->isNotEmpty())
    <img src="{{ $listing->images->first()->thumbnail_url }}" alt="" width="400" height="300" decoding="async" @if (! $eager) loading="lazy" @endif {{ $attributes->merge(['class' => 'photo-fill']) }}>
@else
    <span {{ $attributes->merge(['class' => 'no-photo']) }}>No photo</span>
@endif
