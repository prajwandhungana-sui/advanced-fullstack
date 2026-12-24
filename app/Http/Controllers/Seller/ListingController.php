<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ListingRequest;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Services\AddressLookup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private AddressLookup $addressLookup) {}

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
        $slug = $request->query('category');

        // A changed address can hold a list instead of one category.
        if (! is_string($slug)) {
            return view('seller.listings.choose-category', [
                'categories' => Category::orderBy('name')->get(),
            ]);
        }

        return view('seller.listings.create', [
            'category' => Category::where('slug', $slug)->firstOrFail(),
            'cities' => City::orderBy('name')->get(),
        ]);
    }

    /**
     * Save a new listing, which then waits for an admin's approval.
     */
    public function store(ListingRequest $request): RedirectResponse
    {
        $listing = $request->user()->listings()->make($request->listingAttributes());
        $listing->status = ListingStatus::Pending;
        $this->locate($listing);

        DB::transaction(function () use ($request, $listing): void {
            $listing->save();
            $this->storePhotos($listing, $request);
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

        $listing->fill($request->listingAttributes());
        $listing->status = ListingStatus::Pending;
        $listing->rejection_reason = null;

        if ($listing->isDirty(['address', 'city_id']) || $listing->latitude === null) {
            $this->locate($listing);
        }

        DB::transaction(function () use ($request, $listing, $removedImages): void {
            $listing->save();

            // Changing only photos would leave the listing's own row as it
            // was, and an admin with the page open must see that it changed.
            $listing->touch();

            $listing->images()->whereKey($removedImages->modelKeys())->delete();
            $this->storePhotos($listing, $request);
        });

        $this->deleteFiles($removedImages);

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

        $images = $listing->images()->get();
        $listing->delete();
        $this->deleteFiles($images);

        return redirect()
            ->route('seller.listings.index')
            ->with('status', 'Your listing was deleted.');
    }

    /**
     * Save the coordinates of the address, or none if it cannot be found.
     * This runs before the transaction, so a slow answer never locks tables.
     */
    private function locate(Listing $listing): void
    {
        $place = $this->addressLookup->find($listing->address, City::findOrFail($listing->city_id));

        $listing->latitude = $place['latitude'] ?? null;
        $listing->longitude = $place['longitude'] ?? null;
    }

    /**
     * The browser sends a small copy of each photo in the same order. If the
     * numbers differ, the copies cannot be matched and are not used.
     */
    private function storePhotos(Listing $listing, ListingRequest $request): void
    {
        /** @var list<UploadedFile> $photos */
        $photos = array_values($request->file('photos', []));
        /** @var list<UploadedFile> $thumbnails */
        $thumbnails = array_values($request->file('thumbnails', []));
        $hasThumbnails = count($thumbnails) === count($photos);

        foreach ($photos as $index => $photo) {
            $listing->images()->create([
                'path' => $photo->store('listings', 'public'),
                'thumbnail_path' => $hasThumbnails ? $thumbnails[$index]->store('listings/thumbnails', 'public') : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, ListingImage>  $images
     */
    private function deleteFiles(Collection $images): void
    {
        Storage::disk('public')->delete(
            $images->flatMap(fn (ListingImage $image): array => [$image->path, $image->thumbnail_path])->filter()->all(),
        );
    }
}
