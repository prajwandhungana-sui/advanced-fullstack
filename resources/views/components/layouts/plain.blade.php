@props(['title'])

{{-- For pages that must open when the database or the session does not work.
     Never use the signed-in user, a query or session data in here. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <x-page-head :title="$title" />
    <body>
        <a href="#main" class="skip-link">Skip to content</a>

        <header class="site-header on-accent">
            <div class="wrap site-header__inner">
                <a href="{{ route('home') }}" class="site-name"><img src="{{ asset('images/kinbech-logo.webp') }}" alt="{{ config('app.name') }}" width="383" height="160"></a>
            </div>
        </header>

        <main id="main" class="wrap page">
            {{ $slot }}
        </main>

        <x-site-footer />
    </body>
</html>
