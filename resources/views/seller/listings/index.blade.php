<x-layouts.app title="My listings">
    <h1>My listings</h1>

    @if ($listings->isEmpty())
        <x-empty-state title="No listings yet">
            <p>You have not posted anything yet.</p>
            <x-button :href="route('seller.listings.create')" variant="highlight">Post your first listing</x-button>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($listings as $listing)
                <li class="row">
                    <div class="row__photo"><x-listing-photo :listing="$listing" /></div>
                    <div class="row__main">
                        <h2 class="row__title"><a href="{{ route('listings.show', $listing) }}" class="hover:underline">{{ $listing->title }}</a></h2>
                        <p>{{ $listing->formatted_price }}</p>
                        <p class="soft small">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                        <p class="my-1"><x-status-badge :status="$listing->status" /></p>
                        @if ($listing->rejection_reason)
                            <p>Reason: {{ $listing->rejection_reason }}</p>
                        @elseif ($listing->status === App\Enums\ListingStatus::Pending)
                            <p class="soft small">Buyers cannot see this yet</p>
                        @endif
                    </div>
                    <div class="cluster">
                        @can('update', $listing)
                            <x-button :href="route('seller.listings.edit', $listing)" variant="outline">Edit<span class="sr-only"> {{ $listing->title }}</span></x-button>
                        @endcan
                        @can('close', $listing)
                            @php($closedWord = $listing->type === App\Enums\ListingType::Rent ? 'rented' : 'sold')
                            <form method="POST" action="{{ route('seller.closed-listings.store', $listing) }}" data-confirm="Mark this as {{ $closedWord }}? You cannot edit it afterwards." data-confirm-yes="Mark as {{ $closedWord }}">
                                @csrf
                                <x-button variant="outline">Mark as {{ $closedWord }}<span class="sr-only">: {{ $listing->title }}</span></x-button>
                            </form>
                        @endcan
                        <form method="POST" action="{{ route('seller.listings.destroy', $listing) }}" data-confirm="Delete this listing and its photos? This cannot be undone." data-confirm-yes="Delete listing">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger">Delete<span class="sr-only"> {{ $listing->title }}</span></x-button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $listings->links() }}
    @endif
</x-layouts.app>
