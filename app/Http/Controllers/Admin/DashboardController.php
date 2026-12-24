<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ListingStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'buyersCount' => User::where('role', UserRole::Buyer)->count(),
            'sellersCount' => User::where('role', UserRole::Seller)->count(),
            'pendingListingsCount' => Listing::where('status', ListingStatus::Pending)->count(),
        ]);
    }
}
