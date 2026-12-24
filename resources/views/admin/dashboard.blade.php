<x-layouts.app title="Admin dashboard">
    <h1 class="text-3xl font-semibold">Admin dashboard</h1>

    <dl class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Listings to review" :value="$pendingListingsCount" />
        <x-stat label="Buyers" :value="$buyersCount" />
        <x-stat label="Sellers" :value="$sellersCount" />
    </dl>
</x-layouts.app>
