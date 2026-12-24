<x-layouts.app title="Sign up">
    <div class="narrow stack">
        @if ($listing)
            <p class="notice">Sign up to save or send an enquiry. You will come back to <strong>{{ $listing->title }}</strong>.</p>
        @endif

        <h1>Create an account</h1>

        <form method="POST" action="{{ route('register.store') }}" class="panel">
            @csrf

            <fieldset class="flex flex-col gap-2" @error('role') aria-describedby="role-error" @enderror>
                <legend class="mb-2 font-bold">I want to</legend>
                <div class="choices">
                    @foreach (['buyer' => 'Buy or rent', 'seller' => 'Sell or let'] as $role => $label)
                        <label class="choice">
                            <input type="radio" name="role" value="{{ $role }}" required @checked(old('role', request()->query('role')) === $role)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="role" />
            </fieldset>

            <x-field name="name" label="Full name" autocomplete="name" maxlength="255" required />
            <x-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" required />
            <x-field name="phone" label="Mobile number" type="tel" autocomplete="tel" hint="Required for sellers. Buyers only see it after you accept their enquiry." />

            <x-select name="city_id" label="City" placeholder="Choose a city" :options="$cities->pluck('name', 'id')" required />

            <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." minlength="8" maxlength="72" required />
            <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" maxlength="72" required />

            <x-button>Create account</x-button>
        </form>

        <p>Already have an account? <a href="{{ route('login', array_filter(['listing' => $listing?->id])) }}" class="text-link">Log in</a></p>
    </div>
</x-layouts.app>
