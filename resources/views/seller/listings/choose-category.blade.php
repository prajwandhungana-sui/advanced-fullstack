<x-layouts.app title="Post a listing">
    <div>
        <h1>What are you listing?</h1>
        <p class="soft">The next page only asks what that category needs.</p>
    </div>

    <x-category-picker :categories="$categories" :link="fn ($category) => route('seller.listings.create', ['category' => $category->slug])" />
</x-layouts.app>
