@props(['listing', 'saved' => false, 'eager' => false, 'near' => null])

<div class="listing-cell">
    <article class="listing-card">
        <div class="listing-card__photo" style="view-transition-name: listing-{{ $listing->id }}">
            <x-listing-photo :listing="$listing" :eager="$eager" />
            @if ($listing->status->isClosed())
                <x-status-badge :status="$listing->status" />
            @else
                <span class="tag tag--{{ $listing->type->value }}">{{ $listing->type->label() }}</span>
            @endif
        </div>
        <div class="listing-card__body">
            <p class="listing-card__price">{{ $listing->formatted_price }}</p>
            <h3 class="listing-card__title"><a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a></h3>
            @if ($near)
                @php($km = $listing->distanceInKm(...$near))
                <p class="small font-semibold">
                    {{ $listing->latitude === null ? 'City centre' : '' }}
                    {{ $km < 1 ? 'less than 1 km' : 'about '.number_format($km).' km' }} from you
                </p>
            @endif
            <div class="listing-card__foot">
                <p class="soft small">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                <x-favourite-button :listing="$listing" :saved="$saved" />
            </div>
        </div>
    </article>
</div>
