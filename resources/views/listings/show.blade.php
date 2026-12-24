<x-layouts.app :title="$listing->title">
    @if ($listing->status !== App\Enums\ListingStatus::Approved)
        <p class="rounded-md bg-amber-100 px-4 py-3 text-amber-950">{{ $listing->status->label() }}. Buyers cannot see this listing.</p>
    @endif

    <div class="grid items-start gap-8 lg:grid-cols-5">
        <div class="flex flex-col gap-3 lg:col-span-3">
            @forelse ($listing->images as $image)
                <img
                    src="{{ $image->url }}"
                    alt="Photo {{ $loop->iteration }} of {{ $listing->title }}"
                    class="max-h-[36rem] w-full rounded-lg bg-stone-200 object-contain"
                    @if (! $loop->first) loading="lazy" @endif
                >
            @empty
                <x-listing-photo :listing="$listing" class="aspect-4/3 w-full rounded-lg" />
            @endforelse
        </div>

        <div class="flex flex-col gap-6 lg:col-span-2">
            <div class="flex flex-col gap-2">
                <p class="text-stone-600">{{ $listing->category->name }}, {{ mb_strtolower($listing->type->label()) }}</p>
                <h1 class="text-3xl font-semibold wrap-break-word">{{ $listing->title }}</h1>
                <p class="text-2xl font-semibold text-brand">{{ $listing->formatted_price }}</p>
                <p class="wrap-break-word">{{ $listing->address }}, {{ $listing->city->name }}</p>
            </div>

            @if ($listing->detailRows())
                <dl class="grid grid-cols-2 gap-4 border-y border-stone-200 py-4">
                    @foreach ($listing->detailRows() as $label => $value)
                        <div>
                            <dt class="text-sm text-stone-600">{{ $label }}</dt>
                            <dd class="font-medium wrap-break-word">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if ($listing->category->slug === 'land')
                <p class="rounded-md bg-amber-100 px-4 py-3 text-amber-950">
                    We do not check land ownership. Check the ownership documents yourself before paying anything.
                </p>
            @endif

            <p class="whitespace-pre-line wrap-break-word">{{ $listing->description }}</p>

            <p class="text-sm text-stone-600">Posted by {{ $listing->seller->name }} on {{ $listing->created_at->format('j F Y') }}</p>
        </div>
    </div>
</x-layouts.app>
