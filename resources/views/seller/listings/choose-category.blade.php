<x-layouts.app title="Post a listing">
    <h1 class="text-3xl font-semibold">What are you listing?</h1>

    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($categories as $category)
            <li>
                <a href="{{ route('seller.listings.create', ['category' => $category->slug]) }}" class="block rounded-lg border border-stone-300 bg-white p-5 text-lg font-medium hover:border-brand hover:bg-brand-light">{{ $category->name }}</a>
            </li>
        @endforeach
    </ul>
</x-layouts.app>
