<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ListingRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * Show the seller's own listings.
     */
    public function index(Request $request): View
    {
        return view('seller.listings.index', [
            'listings' => $request->user()->listings()
                ->with(['category', 'city', 'images'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    /**
     * Ask for a category first, then show the form with that category's fields.
     */
    public function create(Request $request): View
    {
        if (! $request->filled('category')) {
            return view('seller.listings.choose-category', [
                'categories' => Category::orderBy('name')->get(),
            ]);
        }

        return view('seller.listings.create', [
            'category' => Category::where('slug', $request->string('category')->toString())->firstOrFail(),
            'cities' => City::orderBy('name')->get(),
        ]);
    }

    /**
     * Save a new listing, which then waits for an admin's approval.
     */
    public function store(ListingRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $listing = $request->user()->listings()->make($request->listingAttributes());
            $listing->status = ListingStatus::Pending;
            $listing->save();

            $this->storePhotos($listing, $request->file('photos', []));
        });

        return redirect()
            ->route('seller.listings.index')
            ->with('status', 'Your listing was sent for approval.');
    }

    /**
     * Show the form for editing a listing.
     */
    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('seller.listings.edit', [
            'listing' => $listing->load(['category', 'images']),
            'cities' => City::orderBy('name')->get(),
        ]);
    }

    /**
     * Save changes. The listing needs approval again, so that approved
     * content cannot be swapped for something an admin has not seen.
     */
    public function update(ListingRequest $request, Listing $listing): RedirectResponse
    {
        $removedImages = $listing->images()->whereKey($request->validated('remove_photos', []))->get();

        DB::transaction(function () use ($request, $listing, $removedImages): void {
            $listing->fill($request->listingAttributes());
            $listing->status = ListingStatus::Pending;
            $listing->save();

            $listing->images()->whereKey($removedImages->modelKeys())->delete();
            $this->storePhotos($listing, $request->file('photos', []));
        });

        Storage::disk('public')->delete($removedImages->pluck('path')->all());

        return redirect()
            ->route('seller.listings.index')
            ->with('status', 'Your changes were sent for approval.');
    }

    /**
     * Delete a listing and its photos.
     */
    public function destroy(Listing $listing): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        $paths = $listing->images()->pluck('path')->all();
        $listing->delete();
        Storage::disk('public')->delete($paths);

        return redirect()
            ->route('seller.listings.index')
            ->with('status', 'Your listing was deleted.');
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     */
    private function storePhotos(Listing $listing, array $photos): void
    {
        foreach ($photos as $photo) {
            $listing->images()->create(['path' => $photo->store('listings', 'public')]);
        }
    }
}
