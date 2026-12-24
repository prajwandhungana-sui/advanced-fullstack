@props(['listing'])

<div {{ $attributes->merge(['class' => 'gallery']) }} data-gallery>
    <div
        class="gallery__strip"
        style="view-transition-name: listing-{{ $listing->id }}"
        @if ($listing->images->count() > 1) tabindex="0" role="region" aria-label="Photos of {{ $listing->title }}" @endif
    >
        @forelse ($listing->images as $image)
            <div class="gallery__photo" id="photo-{{ $loop->iteration }}">
                <img
                    src="{{ $image->url }}"
                    alt="Photo {{ $loop->iteration }} of {{ $listing->title }}"
                    width="1200"
                    height="900"
                    decoding="async"
                    @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                >
            </div>
        @empty
            <div class="gallery__photo"><span class="no-photo">No photo</span></div>
        @endforelse
    </div>

    @if ($listing->images->count() > 1)
        <div class="gallery__thumbs">
            @foreach ($listing->images as $image)
                <a href="#photo-{{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif aria-label="Show photo {{ $loop->iteration }}">
                    <img src="{{ $image->thumbnail_url }}" alt="" width="120" height="120" loading="lazy" decoding="async" class="photo-fill">
                </a>
            @endforeach
        </div>
    @endif
</div>
