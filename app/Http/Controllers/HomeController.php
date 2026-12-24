<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HomeController extends Controller
{
    /**
     * Show the home page, or only its latest listings when the script asks
     * for them after the visitor picks another city.
     */
    public function __invoke(Request $request): Response
    {
        $cities = City::orderBy('name')->get();
        $city = $request->has('city')
            ? $cities->firstWhere('slug', $request->query('city'))
            : $cities->find($request->user()?->city_id);

        $view = view('home', [
            'cities' => $cities,
            'city' => $city,
            'categories' => Category::orderBy('name')->get(),
            'listings' => Listing::approved()
                ->when($city, fn ($query) => $query->whereBelongsTo($city))
                ->with(['category', 'city', 'images'])
                ->latest()
                ->orderByDesc('id')
                ->limit(8)
                ->get(),
            'savedIds' => $request->user()?->savedListingIds() ?? [],
        ]);

        // One address gives two answers, so caches must keep them apart.
        return response($view->fragmentIf($request->hasHeader('X-Fragment'), 'latest'))
            ->header('Vary', 'X-Fragment');
    }
}
