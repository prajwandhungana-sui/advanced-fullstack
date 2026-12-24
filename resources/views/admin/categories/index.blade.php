<x-layouts.app title="Categories">
    <h1>Categories</h1>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="search-line">
        @csrf
        <x-field name="name" label="New category name" maxlength="50" required />
        <x-button>Add category</x-button>
    </form>

    @if ($categories->isEmpty())
        <x-empty-state title="No categories">
            <p>Sellers cannot post until you add one.</p>
        </x-empty-state>
    @else
        <ul class="rows">
            @foreach ($categories as $category)
                <li class="row">
                    <div class="row__main">
                        <h2 class="row__title">{{ $category->name }}</h2>
                        <p class="soft small">{{ $category->listings_count }} {{ Str::plural('listing', $category->listings_count) }}</p>
                    </div>
                    <div class="cluster">
                        <x-button :href="route('admin.categories.edit', $category)" variant="outline">Rename<span class="sr-only"> {{ $category->name }}</span></x-button>
                        @if ($category->listings_count > 0)
                            <span class="soft small">In use, cannot be deleted</span>
                        @else
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete this category?" data-confirm-yes="Delete category">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger">Delete<span class="sr-only"> {{ $category->name }}</span></x-button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
