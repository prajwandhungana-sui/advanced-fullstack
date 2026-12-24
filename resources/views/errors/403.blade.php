<x-layouts.app title="Page not allowed">
    <x-error-message code="403" title="You cannot open this page">
        @auth
            <p>You are logged in as {{ auth()->user()->name }}, with {{ auth()->user()->role === App\Enums\UserRole::Admin ? 'an' : 'a' }} {{ auth()->user()->role->value }} account. This page is not for that account.</p>
            <div class="cluster">
                <x-button :href="route('dashboard')">Go to your dashboard</x-button>
                <x-button :href="route('listings.index')" variant="outline">Browse listings</x-button>
            </div>
        @else
            <p>Log in with an account that can use it.</p>
            <div class="cluster">
                <x-button :href="route('login')">Log in</x-button>
                <x-button :href="route('listings.index')" variant="outline">Browse listings</x-button>
            </div>
        @endauth
    </x-error-message>
</x-layouts.app>
