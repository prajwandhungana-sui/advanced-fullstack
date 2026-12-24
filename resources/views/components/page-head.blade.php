@props(['title'])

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
