<x-layouts.app title="Saved listings">
    <h1>Saved listings</h1>

    @if ($listings->isEmpty())
        <x-empty-state title="Nothing saved yet">
            <p>Tap Save on a listing to keep it here.</p>
            <x-button :href="route('listings.index')">Browse listings</x-button>
        </x-empty-state>
    @else
        <div class="listing-grid">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" saved :eager="$loop->index < 2" />
            @endforeach
        </div>

        {{ $listings->links() }}

        <div><x-button :href="route('listings.index')">Browse more listings</x-button></div>
    @endif
</x-layouts.app>
