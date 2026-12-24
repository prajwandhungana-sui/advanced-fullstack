@props(['code', 'title'])

<section class="error-message" aria-labelledby="error-title">
    <p class="error-message__code"><span class="sr-only">Error </span>{{ $code }}</p>
    <div class="stack">
        <h1 id="error-title">{{ $title }}</h1>
        {{ $slot }}
    </div>
</section>
