<x-layouts.app title="Page not found">
    <x-error-message code="404" title="We could not find this page">
        <p>The address may be wrong, or the listing may have been removed.</p>
        <div class="cluster">
            <x-button :href="route('listings.index')">Browse listings</x-button>
            <x-button :href="route('home')" variant="outline">Go to the home page</x-button>
        </div>
    </x-error-message>
</x-layouts.app>
