<?php

namespace App\Http\Controllers\Auth;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

trait ReturnsToListing
{
    /**
     * Remember the listing a visitor came from, so that they return to it
     * after logging in. Only an ID is accepted, never a web address, so a
     * link cannot send people to another site.
     */
    private function rememberListing(Request $request): ?Listing
    {
        $listing = Listing::find($request->integer('listing'));

        if ($listing === null || Gate::denies('view', $listing)) {
            return null;
        }

        redirect()->setIntendedUrl(route('listings.show', $listing));

        return $listing;
    }
}
