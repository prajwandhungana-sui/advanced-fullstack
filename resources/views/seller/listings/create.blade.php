<x-layouts.app title="Post a listing">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-3xl font-semibold">Post a listing</h1>
            <p>Category: {{ $category->name }}. <a href="{{ route('seller.listings.create') }}" class="font-medium text-brand underline">Change</a></p>
        </div>

        <form method="POST" action="{{ route('seller.listings.store') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            @include('seller.listings.fields', ['listing' => null, 'category' => $category, 'cities' => $cities])
            <x-button>Send for approval</x-button>
        </form>
    </div>
</x-layouts.app>
