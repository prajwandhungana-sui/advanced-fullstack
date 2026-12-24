{{-- Every other 4xx error. Some of these happen before the session starts, so
     the page cannot know who is logged in and uses the plain layout. --}}
@php
    [$title, $advice] = match ($exception->getStatusCode()) {
        413 => ['Your photos are too large', 'Together they are more than the site can receive. Go back and choose fewer or smaller photos.'],
        419 => ['This page was open too long', 'Nothing was saved. Go back, reload the page and send the form again.'],
        429 => ['Too many tries', 'Wait a minute, then try again.'],
        default => ['This did not work', 'Go back and try again.'],
    };
@endphp

<x-layouts.plain :title="$title">
    <x-error-message :code="$exception->getStatusCode()" :title="$title">
        <p>{{ $advice }}</p>
        <div class="cluster">
            <x-button :href="url()->previous(route('home'))">Go back</x-button>
        </div>
    </x-error-message>
</x-layouts.plain>
