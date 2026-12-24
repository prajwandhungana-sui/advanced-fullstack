@props(['listing'])

<div {{ $attributes->merge(['class' => 'listing-heading']) }}>
    <p class="soft">{{ $listing->category->name }}, {{ mb_strtolower($listing->type->label()) }}</p>
    <h1>{{ $listing->title }}</h1>
    <p class="detail__price">{{ $listing->formatted_price }}</p>
    <p>{{ $listing->address }}, {{ $listing->city->name }}</p>
</div>
