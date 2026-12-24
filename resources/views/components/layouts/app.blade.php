@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} | {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-stone-50 font-sans text-stone-900 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:p-4">Skip to content</a>

        <header class="border-b border-stone-200 bg-white">
            <nav aria-label="Main" class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3">
                <a href="{{ route('home') }}" class="text-lg font-semibold text-brand">{{ config('app.name') }}</a>

                <div class="flex flex-wrap items-center gap-x-2">
                    <a href="{{ route('listings.index') }}" class="rounded-md px-3 py-2 font-medium hover:bg-stone-100">Browse</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-2 font-medium hover:bg-stone-100">Dashboard</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="cursor-pointer rounded-md px-3 py-2 font-medium hover:bg-stone-100">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 font-medium hover:bg-stone-100">Log in</a>
                        <a href="{{ route('register') }}" class="rounded-md bg-brand px-3 py-2 font-medium text-white hover:bg-brand-dark">Sign up</a>
                    @endauth
                </div>
            </nav>
        </header>

        <main id="main" class="mx-auto flex w-full max-w-6xl grow flex-col gap-6 px-4 py-8">
            @if (session('status'))
                <p role="status" class="rounded-md bg-brand-light px-4 py-3 text-brand-dark">{{ session('status') }}</p>
            @endif

            {{ $slot }}
        </main>

        <footer class="border-t border-stone-200 px-4 py-6 text-center text-sm text-stone-600">
            Rooms, flats, land, bikes and electronics in Biratnagar, Kathmandu and Pokhara
        </footer>
    </body>
</html>
