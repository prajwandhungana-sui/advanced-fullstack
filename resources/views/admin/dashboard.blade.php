<x-layouts.app title="Admin dashboard">
    <h1>Admin dashboard</h1>

    <dl class="stats">
        <x-stat label="Listings to review" :value="$pendingListingsCount" />
        <x-stat label="Buyers" :value="$buyersCount" />
        <x-stat label="Sellers" :value="$sellersCount" />
    </dl>

    <div><x-button :href="route('admin.listings.index')">Review listings</x-button></div>
</x-layouts.app>
