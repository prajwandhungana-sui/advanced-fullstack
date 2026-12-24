{{-- Uses the plain layout, so it also opens when the database is down. --}}
<x-layouts.plain title="Something went wrong">
    <x-error-message code="500" title="Something went wrong">
        <p>The problem is on our side. Wait a minute, then try again.</p>
        <div class="cluster">
            <x-button :href="route('home')">Go to the home page</x-button>
        </div>
    </x-error-message>
</x-layouts.plain>
