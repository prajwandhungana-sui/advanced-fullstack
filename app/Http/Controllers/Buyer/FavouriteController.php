<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FavouriteController extends Controller
{
    /**
     * Show the buyer's saved listings, most recently saved first. Sold and
     * rented ones stay, with a label.
     */
    public function index(Request $request): View
    {
        return view('buyer.favourites', [
            'listings' => $request->user()->favourites()
                ->visibleToPublic()
                ->with(['category', 'city', 'images'])
                ->orderByPivot('id', 'desc')
                ->paginate(12),
        ]);
    }

    /**
     * Save a listing. Saving it twice changes nothing.
     */
    public function store(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $listing);

        $request->user()->favourites()->syncWithoutDetaching($listing);

        return $this->reply($request, true);
    }

    /**
     * Remove a listing from the buyer's own favourites.
     */
    public function destroy(Request $request, Listing $listing): JsonResponse|RedirectResponse
    {
        $request->user()->favourites()->detach($listing);

        return $this->reply($request, false);
    }

    /**
     * Answer the script with JSON, and a normal form with a page.
     */
    private function reply(Request $request, bool $saved): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['saved' => $saved])
            : back()->with('status', $saved ? 'Saved to your favourites.' : 'Removed from your favourites.');
    }
}
