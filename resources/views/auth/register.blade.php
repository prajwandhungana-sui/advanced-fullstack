<x-layouts.app title="Sign up">
    <div class="mx-auto flex w-full max-w-md flex-col gap-6">
        <h1 class="text-3xl font-semibold">Create an account</h1>

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            <fieldset class="flex flex-col gap-2" @error('role') aria-describedby="role-error" @enderror>
                <legend class="mb-2 font-medium">I want to</legend>
                <div class="grid grid-cols-2 gap-3">
                    @foreach (['buyer' => 'Buy or rent', 'seller' => 'Sell or let'] as $role => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-stone-400 bg-white px-3 py-3 has-checked:border-brand has-checked:bg-brand-light">
                            <input type="radio" name="role" value="{{ $role }}" class="size-5 accent-brand" required @checked(old('role') === $role)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-field-error name="role" />
            </fieldset>

            <x-field name="name" label="Full name" autocomplete="name" maxlength="255" required />
            <x-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" required />
            <x-field name="phone" label="Mobile number" type="tel" autocomplete="tel" hint="Required for sellers. Buyers only see it after you accept their enquiry." />

            <div class="flex flex-col gap-1">
                <label for="city_id" class="font-medium">City</label>
                <select
                    id="city_id"
                    name="city_id"
                    required
                    @error('city_id') aria-invalid="true" aria-describedby="city_id-error" @enderror
                    @class([
                        'w-full rounded-md border bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-brand',
                        'border-red-600' => $errors->has('city_id'),
                        'border-stone-400' => ! $errors->has('city_id'),
                    ])
                >
                    <option value="">Choose a city</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}" @selected((string) old('city_id') === (string) $city->id)>{{ $city->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="city_id" />
            </div>

            <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." minlength="8" maxlength="72" required />
            <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" maxlength="72" required />

            <x-button>Create account</x-button>
        </form>

        <p>Already have an account? <a href="{{ route('login') }}" class="font-medium text-brand underline">Log in</a></p>
    </div>
</x-layouts.app>
