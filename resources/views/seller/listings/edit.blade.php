<x-layouts.app title="Edit listing">
    <div class="medium stack">
        <div>
            <h1>Edit listing</h1>
            <p class="soft">An admin will check your changes before buyers can see the listing again.</p>
        </div>

        <form method="POST" action="{{ route('seller.listings.update', $listing) }}" enctype="multipart/form-data" class="panel" data-busy-label="Uploading…">
            @csrf
            @method('PUT')
            @include('seller.listings.fields', ['listing' => $listing, 'category' => $listing->category, 'cities' => $cities])
            <x-button>Save changes</x-button>
        </form>
    </div>
</x-layouts.app>
