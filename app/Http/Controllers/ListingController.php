<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ListingController extends Controller
{
    /**
     * Show the approved listings, newest first.
     */
    public function index(): View
    {
        return view('listings.index', [
            'listings' => Listing::approved()
                ->with(['category', 'city', 'images'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(12),
        ]);
    }

    /**
     * Show one listing.
     */
    public function show(Listing $listing): View
    {
        Gate::authorize('view', $listing);

        return view('listings.show', [
            'listing' => $listing->load(['category', 'city', 'images', 'seller']),
        ]);
    }
}
