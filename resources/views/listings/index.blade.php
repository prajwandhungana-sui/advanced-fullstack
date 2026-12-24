@php
    $heading = ($category?->name ?? 'Listings').' in '.($city?->name ?? 'all cities');
    $countText = $listings->total().' '.Str::plural('listing', $listings->total());
    $allUrl = route('listings.index', ['city' => 'all']);
@endphp

<x-layouts.app title="Browse listings">
    <h1 data-results-title>{{ $heading }}</h1>

    <div class="browse">
        {{-- An ordinary form, so search and filters also work without JavaScript. --}}
        <form method="GET" action="{{ route('listings.index') }}" class="browse__form" role="search" data-live-search>
            <div class="browse__search stack">
                <div class="search-line">
                    <x-field name="q" label="Search" type="search" maxlength="100" placeholder="Title or area" :value="$filters['q']" />
                    <x-button>Search</x-button>
                </div>
            </div>

            <x-filter-panel :cities="$cities" :categories="$categories" :city="$city" :category="$category" :filters="$filters">
                <x-slot:reset>
                    <a href="{{ $allUrl }}" class="text-link inline-flex min-h-11 items-center" data-search-link>Reset<span class="sr-only"> filters</span></a>
                </x-slot:reset>
                <x-slot:near>
                    <div class="needs-js grid gap-2">
                        <input type="hidden" name="near" value="{{ $filters['near'] ? implode(',', $filters['near']) : '' }}">
                        <x-button type="button" variant="soft" data-near-me><x-location-icon /> Near me</x-button>
                        <p class="small" role="status" data-near-status></p>
                    </div>
                </x-slot:near>
                <x-button type="button" variant="outline" class="needs-js" data-last-filters hidden></x-button>
                <x-button class="filters__submit" data-show-results>Apply filters</x-button>
            </x-filter-panel>
        </form>

        <div class="browse__results stack">
            <p class="sr-only" role="status" data-results-status></p>
            <div class="notice notice--warning cluster" role="alert" data-results-error hidden>
                <p>Could not update results. Check your connection.</p>
                <x-button type="button" variant="outline" data-results-retry>Try again</x-button>
            </div>

            <div class="results stack" data-results>
                @fragment('results')
                    <div class="stack" data-results-heading="{{ $heading }}">
                        @if ($activeFilters)
                            <ul class="cluster" aria-label="Filters in use">
                                @foreach ($activeFilters as $key => $filter)
                                    <li>
                                        <a href="{{ $filter['url'] }}" class="filter-tag" data-search-link data-filter="{{ $key }}" data-label="{{ $filter['label'] }}">
                                            <span class="sr-only">Remove filter:</span> {{ $filter['label'] }} <span aria-hidden="true">×</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($pricesAreWrong)
                            <p class="notice notice--warning">Lowest price must be less than highest price. Showing all prices.</p>
                        @endif

                        <div class="between">
                            <h2 data-results-count>@fragment('count'){{ $countText }}@endfragment found</h2>
                            <p class="soft small">Sorted by: {{ $filters['near'] ? 'Nearest' : 'Latest' }}</p>
                        </div>

                        @if ($listings->isEmpty())
                            <x-empty-state title="Nothing matches your search">
                                <p>Try another word, or remove a filter.</p>
                                <div class="cluster">
                                    <x-button :href="$allUrl" data-search-link>Clear filters</x-button>
                                    @if ($city && count($activeFilters) > 1)
                                        <x-button :href="$activeFilters['city']['url']" variant="outline" data-search-link>Search all cities</x-button>
                                    @endif
                                </div>
                            </x-empty-state>
                        @else
                            <div class="listing-grid" data-results-grid>
                                @foreach ($listings as $listing)
                                    <x-listing-card :listing="$listing" :saved="in_array($listing->id, $savedIds, true)" :eager="$listings->onFirstPage() && $loop->index < 2" :near="$filters['near']" />
                                @endforeach
                            </div>

                            <div class="stack" data-results-pager>
                                @if ($listings->hasMorePages())
                                    <div class="needs-js cluster">
                                        <x-button :href="$listings->nextPageUrl()" variant="outline" data-load-more>Load more</x-button>
                                        <p class="soft small">Showing {{ $listings->lastItem() }} of {{ $listings->total() }}</p>
                                    </div>
                                @endif
                                <div class="no-js-only">{{ $listings->links() }}</div>
                            </div>
                        @endif
                    </div>
                @endfragment
            </div>
        </div>
    </div>
</x-layouts.app>
