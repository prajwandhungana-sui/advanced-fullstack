@props(['listing'])

@if ($listing->images->isNotEmpty())
    <img src="{{ $listing->images->first()->url }}" alt="" loading="lazy" {{ $attributes->merge(['class' => 'bg-stone-200 object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => 'flex items-center justify-center bg-stone-200 text-sm text-stone-600']) }}>No photo</div>
@endif
