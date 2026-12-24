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

    <div class="flex flex-wrap gap-3">
        <a href="{{ route('seller.listings.create') }}" class="rounded-md bg-brand px-4 py-3 font-medium text-white hover:bg-brand-dark">Post a listing</a>
        <a href="{{ route('seller.listings.index') }}" class="rounded-md border border-stone-400 bg-white px-4 py-3 font-medium hover:bg-stone-100">Manage your listings</a>
    </div>
</x-layouts.app>
