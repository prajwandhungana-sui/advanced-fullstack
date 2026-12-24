<x-layouts.app title="Seller dashboard">
    <div>
        <h1>Hello, {{ $user->name }}</h1>
        <p class="soft">Seller in {{ $user->city?->name }}</p>
    </div>

    <dl class="stats">
        <x-stat label="Your listings" :value="$user->listings_count" />
        <x-stat label="Waiting for approval" :value="$user->pending_listings_count" />
        <x-stat label="New enquiries" :value="$newEnquiriesCount" />
    </dl>

    <div class="cluster">
        <x-button :href="route('seller.listings.index')">Manage your listings</x-button>
        <x-button :href="route('seller.enquiries.index')" variant="outline">See enquiries</x-button>
    </div>
</x-layouts.app>
