@props(['title', 'hero' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($accountCity) data-city="{{ $accountCity }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} | {{ config('app.name') }}</title>
        {{-- Runs before the first paint, so the saved city colour never flashes. --}}
        <script>
            (function (root) {
                root.classList.add('js');
                try {
                    var city = localStorage.getItem('marketplace.city');
                    if (city === 'all') root.removeAttribute('data-city');
                    else if (city) root.setAttribute('data-city', city);
                } catch (error) {}
            })(document.documentElement);
        </script>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="apple-touch-icon" href="{{ asset('images/kinbech-icon.png') }}">
        <meta name="theme-color" content="#0b6478">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <a href="#main" class="skip-link">Skip to content</a>

        <header class="site-header on-accent">
            <div class="wrap site-header__inner">
                <a href="{{ route('home') }}" class="site-name"><img src="{{ asset('images/kinbech-logo.webp') }}" alt="{{ config('app.name') }}" width="383" height="160"></a>

                <nav class="site-nav" aria-label="Main">
                    @foreach ($navigation as $routeName => $label)
                        <a href="{{ route($routeName) }}" @if (request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Log out</button>
                        </form>
                    @endauth
                </nav>

                @if ($postUrl)
                    <x-button :href="$postUrl" variant="highlight" class="site-header__action">Post a listing</x-button>
                @endif
            </div>
        </header>

        {{ $hero }}

        <main id="main" class="wrap page">
            @if (session('status'))
                <x-toast>{{ session('status') }}</x-toast>
            @endif
            @if (session('error'))
                <x-toast type="error">{{ session('error') }}</x-toast>
            @endif

            {{ $slot }}
        </main>

        <footer class="site-footer">
            <div class="wrap">
                <p lang="ne">कोठादेखि जग्गासम्म, सबै एकै ठाउँमा</p>
                <p>{{ config('app.name') }}. Rooms, flats, land, bikes and electronics in Biratnagar, Kathmandu and Pokhara.</p>
            </div>
        </footer>

        <div class="toast-region" data-toasts aria-live="polite"></div>
        <x-confirm-dialog />
    </body>
</html>
