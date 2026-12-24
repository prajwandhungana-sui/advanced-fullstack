@props(['cities', 'categories', 'city' => null, 'category' => null, 'filters' => [], 'near' => null, 'reset' => null])

{{-- The page using it supplies the form around it. --}}
<x-button type="button" variant="outline" class="filters-toggle self-start" data-open-filters aria-controls="filters" aria-expanded="false">Filters</x-button>
<div class="filters-shade" data-close-filters></div>
<div id="filters" class="filters" data-filters role="group" aria-labelledby="filters-title">
    <div class="between">
        <h2 id="filters-title" class="text-2xl" tabindex="-1">Filters</h2>
        {{ $reset }}
        <button type="button" class="filters__close text-link min-h-11 items-center" data-close-filters>Close</button>
    </div>
    {{ $near }}
    <x-select name="city" label="City" placeholder="All cities" :options="$cities->pluck('name', 'slug')" :value="$city?->slug" />
    <x-select name="category" label="Category" placeholder="All categories" :options="$categories->pluck('name', 'slug')" :value="$category?->slug" />
    <x-select
        name="type"
        label="For sale or rent"
        placeholder="Sale and rent"
        :options="collect(App\Enums\ListingType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])"
        :value="($filters['type'] ?? null)?->value"
    />
    <div class="filters__pair">
        <x-field name="min_price" label="Lowest price" type="number" inputmode="numeric" min="0" step="1" placeholder="Any" :value="$filters['min_price'] ?? null" />
        <x-field name="max_price" label="Highest price" type="number" inputmode="numeric" min="0" step="1" placeholder="Any" :value="$filters['max_price'] ?? null" />
    </div>
    <p class="field__error" role="status" data-price-error></p>
    {{ $slot }}
</div>
