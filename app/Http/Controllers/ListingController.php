<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ListingSearchRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * Show the approved listings, newest first or nearest first. Unknown
     * filters in the address are ignored.
     *
     * The live search script asks for one part of the same page with the
     * X-Fragment header: the results, or only how many there are.
     */
    public function index(ListingSearchRequest $request): Response
    {
        $filters = $request->filters();
        $cities = City::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $city = $cities->firstWhere('slug', $filters['city']);
        $category = $categories->firstWhere('slug', $filters['category']);

        $view = view('listings.index', [
            'filters' => $filters,
            'cities' => $cities,
            'categories' => $categories,
            'city' => $city,
            'category' => $category,
            'activeFilters' => $this->activeFilters($filters, $city, $category),
            'pricesAreWrong' => $request->hasPricesTheWrongWayRound(),
            'savedIds' => $request->user()?->savedListingIds() ?? [],
            'listings' => Listing::approved()
                ->when($city, fn ($query) => $query->whereBelongsTo($city))
                ->when($category, fn ($query) => $query->whereBelongsTo($category))
                ->when($filters['type'], fn ($query, $type) => $query->where('type', $type))
                ->when($filters['min_price'] !== null, fn ($query) => $query->where('price', '>=', $filters['min_price']))
                ->when($filters['max_price'] !== null, fn ($query) => $query->where('price', '<=', $filters['max_price']))
                ->when($filters['q'] !== '', fn ($query) => $query->whereAny(['title', 'address'], 'like', "%{$filters['q']}%"))
                ->when($filters['near'], fn ($query, $near) => $query->nearestTo(...$near))
                ->with(['category', 'city', 'images'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(12)
                ->withQueryString(),
        ]);

        $fragment = $request->header('X-Fragment');

        // One address gives several answers, so caches must keep them apart.
        return response(in_array($fragment, ['results', 'count'], true) ? $view->fragment($fragment) : $view->render())
            ->header('Vary', 'X-Fragment');
    }

    /**
     * Show one listing. Buyers also get their own latest enquiry about it.
     */
    public function show(Request $request, Listing $listing): View
    {
        Gate::authorize('view', $listing);

        $listing->load(['category', 'city', 'images', 'seller']);
        $buyer = $request->user()?->role === UserRole::Buyer ? $request->user() : null;

        return view('listings.show', [
            'listing' => $listing,
            'isSaved' => $buyer !== null && $buyer->favourites()->whereKey($listing->id)->exists(),
            'enquiry' => $buyer?->enquiries()->whereBelongsTo($listing)->latest('id')->first()?->setRelation('listing', $listing),
        ]);
    }

    /**
     * The filters in use, each with the address that removes it. The city is
     * always named in the address, because the script fills in the remembered
     * city when an address has no filters at all.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, array{label: string, url: string}>
     */
    private function activeFilters(array $filters, ?City $city, ?Category $category): array
    {
        $labels = array_filter([
            'q' => $filters['q'] !== '' ? "“{$filters['q']}”" : null,
            'city' => $city?->name,
            'category' => $category?->name,
            'type' => $filters['type']?->label(),
            'min_price' => $filters['min_price'] !== null ? 'From '.Listing::formatRupees($filters['min_price']) : null,
            'max_price' => $filters['max_price'] !== null ? 'Up to '.Listing::formatRupees($filters['max_price']) : null,
            'near' => $filters['near'] ? 'Nearest first' : null,
        ]);

        $inUse = [
            ...Arr::only($filters, array_keys($labels)),
            'type' => $filters['type']?->value,
            'near' => $filters['near'] ? implode(',', $filters['near']) : null,
        ];

        return Arr::map($labels, fn (string $label, string $key): array => [
            'label' => $label,
            'url' => route('listings.index', ['city' => 'all', ...Arr::except($inUse, $key)]),
        ]);
    }
}
