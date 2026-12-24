@props(['categories', 'link' => null])

{{-- $link builds the address for a category. Without it the names are plain text. --}}
<ul {{ $attributes->merge(['class' => 'categories']) }}>
    @foreach ($categories as $category)
        <li>
            @if ($link)
                <a href="{{ $link($category) }}" class="category">{{ $category->name }}</a>
            @else
                <span class="category">{{ $category->name }}</span>
            @endif
        </li>
    @endforeach
</ul>
