<x-layouts.app title="Seller dashboard">
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-semibold">Hello, {{ $user->name }}</h1>
        <p class="text-stone-600">Seller in {{ $user->city?->name }}</p>
    </div>

    <dl class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Your listings" :value="$user->listings_count" />
        <x-stat label="Waiting for approval" :value="$user->pending_listings_count" />
        <x-stat label="New enquiries" :value="$newEnquiriesCount" />
    </dl>
</x-layouts.app>
