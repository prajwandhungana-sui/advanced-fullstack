<x-layouts.app title="Edit listing">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-3xl font-semibold">Edit listing</h1>
            <p class="text-stone-700">An admin will check your changes before buyers can see the listing again.</p>
        </div>

        <form method="POST" action="{{ route('seller.listings.update', $listing) }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            @method('PUT')
            @include('seller.listings.fields', ['listing' => $listing, 'category' => $listing->category, 'cities' => $cities])
            <x-button>Save changes</x-button>
        </form>
    </div>
</x-layouts.app>
