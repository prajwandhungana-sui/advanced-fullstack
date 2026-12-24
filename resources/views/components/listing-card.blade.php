@props(['listing'])

<article class="relative flex flex-col overflow-hidden rounded-lg border border-stone-200 bg-white hover:border-brand">
    <x-listing-photo :listing="$listing" class="aspect-4/3 w-full" />
    <div class="flex grow flex-col gap-1 p-4">
        <p class="text-lg font-semibold">{{ $listing->formatted_price }}</p>
        <h2 class="wrap-break-word">
            <a href="{{ route('listings.show', $listing) }}" class="after:absolute after:inset-0">{{ $listing->title }}</a>
        </h2>
        <p class="text-sm text-stone-600">{{ $listing->category->name }}, {{ $listing->city->name }}</p>
    </div>
</article>
