<x-layouts.app title="Post a listing">
    <div class="medium stack">
        <div>
            <h1>Post a listing</h1>
            <p>Category: {{ $category->name }}. <a href="{{ route('seller.listings.create') }}" class="text-link">Change</a></p>
        </div>

        <form method="POST" action="{{ route('seller.listings.store') }}" enctype="multipart/form-data" class="panel" data-busy-label="Uploading…">
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            @include('seller.listings.fields', ['listing' => null, 'category' => $category, 'cities' => $cities])
            <x-button>Send for approval</x-button>
            <p class="soft small">An admin checks every listing before buyers can see it.</p>
        </form>
    </div>
</x-layouts.app>
