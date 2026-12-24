<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ClosedListingController extends Controller
{
    /**
     * Mark a live listing as sold, or as rented if it was for rent.
     */
    public function store(Listing $listing): RedirectResponse
    {
        Gate::authorize('close', $listing);

        $listing->status = $listing->type === ListingType::Rent ? ListingStatus::Rented : ListingStatus::Sold;
        $listing->save();

        return redirect()
            ->route('seller.listings.index')
            ->with('status', "Marked as {$listing->status->value}.");
    }
}
