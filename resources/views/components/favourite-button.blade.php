@props(['listing', 'saved' => false, 'boxed' => false])

@php($classes = $boxed ? 'favourite favourite--boxed' : 'favourite')

{{-- Only buyers can save. Visitors are sent to log in and come back here. --}}
@guest
    <a href="{{ route('login', ['listing' => $listing->id]) }}" class="{{ $classes }}">
        <x-heart />
        Save<span class="sr-only"> {{ $listing->title }}</span>
    </a>
@else
    @if (auth()->user()->role === App\Enums\UserRole::Buyer)
        <form method="POST" action="{{ route('buyer.favourites.store', $listing) }}" data-favourite>
            @csrf
            <input type="hidden" name="_method" value="{{ $saved ? 'DELETE' : 'POST' }}">
            <button type="submit" class="{{ $classes }}" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                <x-heart />
                <span data-favourite-label>{{ $saved ? 'Saved' : 'Save' }}</span><span class="sr-only"> {{ $listing->title }}</span>
            </button>
        </form>
    @endif
@endguest
