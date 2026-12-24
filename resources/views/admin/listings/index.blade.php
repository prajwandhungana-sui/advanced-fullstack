<x-layouts.app title="Pending listings">
    <div class="between">
        <h1>{{ $listings->total() }} {{ Str::plural('listing', $listings->total()) }} to review</h1>
        @if ($listings->isNotEmpty() && $listings->onFirstPage())
            <x-button :href="route('admin.listings.show', $listings->first())">Review the oldest</x-button>
        @endif
    </div>

    @if ($listings->isEmpty())
        <x-empty-state title="Nothing to review">
            <p>New and edited listings appear here.</p>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($listings as $listing)
                <li class="row">
                    <div class="row__photo"><x-listing-photo :listing="$listing" /></div>
                    <div class="row__main">
                        <h2 class="row__title">{{ $listing->title }}</h2>
                        <p>{{ $listing->formatted_price }}</p>
                        <p class="soft small">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                        <p class="soft small">Waiting for {{ $listing->updated_at->diffForHumans(null, true) }}</p>
                    </div>
                    <x-button :href="route('admin.listings.show', $listing)" variant="outline">Review<span class="sr-only"> {{ $listing->title }}</span></x-button>
                </li>
            @endforeach
        </ul>

        {{ $listings->links() }}
    @endif
</x-layouts.app>
