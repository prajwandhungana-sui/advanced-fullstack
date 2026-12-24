@props(['title', 'hero' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($accountCity) data-city="{{ $accountCity }}" @endif>
    <x-page-head :title="$title" />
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

        <x-site-footer />

        <div class="toast-region" data-toasts aria-live="polite"></div>
        <x-confirm-dialog />
    </body>
</html>
