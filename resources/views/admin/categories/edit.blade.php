<x-layouts.app title="Rename category">
    <a href="{{ route('admin.categories.index') }}" class="text-link self-start">Back to categories</a>
    <h1>Rename {{ $category->name }}</h1>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="search-line">
        @csrf
        @method('PUT')
        <x-field name="name" label="Category name" maxlength="50" :value="$category->name" required />
        <x-button>Save name</x-button>
    </form>
</x-layouts.app>
