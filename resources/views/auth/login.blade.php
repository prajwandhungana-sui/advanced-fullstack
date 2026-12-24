<x-layouts.app title="Log in">
    <div class="narrow stack">
        @if ($listing)
            <p class="notice">Log in to save or send an enquiry. You will come back to <strong>{{ $listing->title }}</strong>.</p>
        @endif

        <h1>Log in</h1>

        <form method="POST" action="{{ route('login.store') }}" class="panel">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="email" required />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />

            <label class="check">
                <input type="checkbox" name="remember" value="1">
                Keep me logged in
            </label>

            <x-button>Log in</x-button>
        </form>

        <p>New here? <a href="{{ route('register', array_filter(['listing' => $listing?->id])) }}" class="text-link">Create an account</a></p>
    </div>
</x-layouts.app>
