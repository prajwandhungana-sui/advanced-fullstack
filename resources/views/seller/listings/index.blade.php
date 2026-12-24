<x-layouts.app title="Your listings">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-semibold">Your listings</h1>
        <a href="{{ route('seller.listings.create') }}" class="rounded-md bg-brand px-4 py-3 font-medium text-white hover:bg-brand-dark">Post a listing</a>
    </div>

    @if ($listings->isEmpty())
        <p class="text-stone-700">You have not posted anything yet.</p>
    @else
        <ul class="flex flex-col divide-y divide-stone-200 rounded-lg border border-stone-200 bg-white">
            @foreach ($listings as $listing)
                <li class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                    <x-listing-photo :listing="$listing" class="aspect-4/3 w-full shrink-0 rounded-md sm:w-32" />
                    <div class="min-w-0 grow">
                        <h2 class="font-medium wrap-break-word"><a href="{{ route('listings.show', $listing) }}" class="hover:underline">{{ $listing->title }}</a></h2>
                        <p>{{ $listing->formatted_price }}</p>
                        <p class="text-sm text-stone-600">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
                        <p class="text-sm font-medium">{{ $listing->status->label() }}</p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        @can('update', $listing)
                            <a href="{{ route('seller.listings.edit', $listing) }}" class="rounded-md border border-stone-400 px-3 py-2 font-medium hover:bg-stone-100">Edit<span class="sr-only"> {{ $listing->title }}</span></a>
                        @endcan
                        <form method="POST" action="{{ route('seller.listings.destroy', $listing) }}" data-confirm="Delete this listing and its photos? This cannot be undone.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer rounded-md border border-red-700 px-3 py-2 font-medium text-red-700 hover:bg-red-50">Delete<span class="sr-only"> {{ $listing->title }}</span></button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        {{ $listings->links() }}
    @endif
</x-layouts.app>
