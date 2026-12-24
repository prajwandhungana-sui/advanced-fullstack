<x-layouts.app title="Buyer dashboard">
    <div class="flex flex-col gap-1">
        <h1 class="text-3xl font-semibold">Hello, {{ $user->name }}</h1>
        <p class="text-stone-600">Buyer in {{ $user->city?->name }}</p>
    </div>

    <dl class="grid gap-4 sm:grid-cols-2">
        <x-stat label="Saved listings" :value="$user->favourites_count" />
        <x-stat label="Enquiries sent" :value="$user->enquiries_count" />
    </dl>
</x-layouts.app>
