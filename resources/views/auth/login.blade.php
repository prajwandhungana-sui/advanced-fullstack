<x-layouts.app title="Log in">
    <div class="mx-auto flex w-full max-w-md flex-col gap-6">
        <h1 class="text-3xl font-semibold">Log in</h1>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="email" required />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />

            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-5 accent-brand">
                Keep me logged in
            </label>

            <x-button>Log in</x-button>
        </form>

        <p>New here? <a href="{{ route('register') }}" class="font-medium text-brand underline">Create an account</a></p>
    </div>
</x-layouts.app>
