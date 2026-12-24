<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the buyer's dashboard.
     */
    public function __invoke(Request $request): View
    {
        return view('buyer.dashboard', [
            'user' => $request->user()->load('city')->loadCount(['favourites', 'enquiries']),
        ]);
    }
}
