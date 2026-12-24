<x-layouts.app title="Buyer dashboard">
    <div>
        <h1>Hello, {{ $user->name }}</h1>
        <p class="soft">Buyer in {{ $user->city?->name }}</p>
    </div>

    <dl class="stats">
        <x-stat label="Saved listings" :value="$user->favourites_count" />
        <x-stat label="Enquiries sent" :value="$user->enquiries_count" />
    </dl>

    <div class="cluster">
        <x-button :href="route('listings.index')">Browse listings</x-button>
        <x-button :href="route('buyer.favourites.index')" variant="outline">See saved listings</x-button>
        <x-button :href="route('buyer.enquiries.index')" variant="outline">See enquiries</x-button>
    </div>
</x-layouts.app>
