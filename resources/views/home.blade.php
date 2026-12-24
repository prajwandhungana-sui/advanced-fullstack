<x-layouts.app title="Buy, sell and rent locally">
    <section class="flex max-w-2xl flex-col items-start gap-6 py-8 sm:py-16">
        <h1 class="text-4xl font-semibold text-balance sm:text-5xl">Buy, sell and rent in your city</h1>
        <p class="text-lg text-stone-700">
            Rooms, flats, land, second-hand bikes and electronics in Biratnagar, Kathmandu and Pokhara,
            all in one place.
        </p>

        @guest
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="rounded-md bg-brand px-4 py-3 font-medium text-white hover:bg-brand-dark">Create an account</a>
                <a href="{{ route('login') }}" class="rounded-md border border-stone-400 bg-white px-4 py-3 font-medium hover:bg-stone-100">Log in</a>
            </div>
        @else
            <a href="{{ route('dashboard') }}" class="rounded-md bg-brand px-4 py-3 font-medium text-white hover:bg-brand-dark">Go to your dashboard</a>
        @endguest
    </section>
</x-layouts.app>
