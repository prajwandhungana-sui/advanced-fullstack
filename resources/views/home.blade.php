<x-layouts.app title="Buy, sell and rent locally">
    <x-slot:hero>
        <section class="home-sign on-accent">
            <div class="wrap home-sign__inner">
                <div class="stack enter">
                    <h1>Buy, sell and rent in your city</h1>
                    <p class="home-sign__lead">Rooms, flats, land, bikes and electronics from people near you.</p>
                </div>

                <form method="GET" action="{{ route('listings.index') }}" class="stack enter enter--2" role="search">
                    <x-city-picker :cities="$cities" :selected="$city?->slug" />
                    <div class="home-search">
                        <x-field name="q" label="What are you looking for?" type="search" maxlength="100" placeholder="Title or area" />
                        <x-button variant="invert">Search</x-button>
                    </div>
                </form>
            </div>
        </section>
    </x-slot:hero>

    <section class="stack enter enter--3" aria-labelledby="categories-title">
        <h2 id="categories-title">Categories</h2>
        <x-category-picker :categories="$categories" :link="fn ($category) => route('listings.index', ['category' => $category->slug])" />
    </section>

    <div data-latest="{{ route('home') }}" data-latest-city="{{ $city?->slug ?? 'all' }}" aria-live="polite">
        @fragment('latest')
            <section class="stack" aria-labelledby="latest-title">
                <div class="between">
                    <h2 id="latest-title">Latest in {{ $city?->name ?? 'all cities' }}</h2>
                    <a href="{{ route('listings.index', ['city' => $city?->slug ?? 'all']) }}" class="text-link">See all listings</a>
                </div>

                @if ($listings->isEmpty())
                    <div class="empty">
                        <p>No listings in {{ $city?->name ?? 'any city' }} yet.</p>
                        @if ($city)
                            <a href="{{ route('listings.index', ['city' => 'all']) }}" class="text-link">See listings in all cities</a>
                        @endif
                    </div>
                @else
                    <div class="listing-grid results-new">
                        @foreach ($listings as $listing)
                            <x-listing-card :listing="$listing" :saved="in_array($listing->id, $savedIds, true)" :eager="$loop->index < 2" />
                        @endforeach
                    </div>
                @endif
            </section>
        @endfragment
    </div>

    <template data-latest-loading>
        <p class="sr-only">Loading listings</p>
        <div class="listing-grid">
            @foreach (range(1, 4) as $placeholder)
                <x-skeleton-card />
            @endforeach
        </div>
    </template>
</x-layouts.app>
