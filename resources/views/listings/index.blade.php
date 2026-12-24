<x-layouts.app title="Browse listings">
    <h1 class="text-3xl font-semibold">Browse listings</h1>

    @if ($listings->isEmpty())
        <p class="text-stone-700">There are no listings yet. Check back soon.</p>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @endforeach
        </div>

        {{ $listings->links() }}
    @endif
</x-layouts.app>
