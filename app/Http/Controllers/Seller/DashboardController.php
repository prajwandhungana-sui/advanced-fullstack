<?php

namespace App\Http\Controllers\Seller;

use App\Enums\EnquiryStatus;
use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the seller's dashboard.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user()->load('city')->loadCount([
            'listings',
            'listings as pending_listings_count' => fn ($query) => $query->where('status', ListingStatus::Pending),
        ]);

        return view('seller.dashboard', [
            'user' => $user,
            'newEnquiriesCount' => Enquiry::where('status', EnquiryStatus::Pending)
                ->whereHas('listing', fn ($query) => $query->whereBelongsTo($user, 'seller'))
                ->count(),
        ]);
    }
}
