<?php

namespace App\Http\Controllers;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class StyleguideController extends Controller
{
    /**
     * Show every component on one page, on a developer's computer only. The
     * examples are made in memory and never saved.
     */
    public function __invoke(): View
    {
        abort_unless(app()->isLocal(), 404);

        // One field is shown with a mistake in it.
        ViewFactory::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'example_price' => 'The price must be at least 1.',
        ])));

        $cities = collect(['Biratnagar', 'Kathmandu', 'Pokhara'])->map(fn (string $name): City => new City(['name' => $name]));
        $categories = collect(['Room', 'Flat', 'Land', 'Bike', 'Electronics'])
            ->map(fn (string $name): Category => new Category(['name' => $name, 'slug' => strtolower($name)]));

        return view('styleguide', [
            'cities' => $cities,
            'categories' => $categories,
            'listings' => [
                $this->listing(1, 'Yamaha FZ 2020, single owner', 250000, ListingType::Sale, $categories[3], $cities[0], ['motorcycle.jpg', 'flat.jpg', 'laptop.jpg']),
                $this->listing(2, 'Room near Lakeside with attached bathroom', 8500, ListingType::Rent, $categories[0], $cities[2], ['flat.jpg']),
                $this->listing(3, '5 dhur land, Tankisinuwari', 1250000, ListingType::Sale, $categories[2], $cities[0], []),
                $this->listing(4, 'Samsung 43 inch TV', 34500, ListingType::Sale, $categories[4], $cities[1], ['laptop.jpg'], ListingStatus::Sold),
            ],
        ]);
    }

    /**
     * @param  list<string>  $pictures
     */
    private function listing(int $id, string $title, int $price, ListingType $type, Category $category, City $city, array $pictures, ListingStatus $status = ListingStatus::Approved): Listing
    {
        $listing = (new Listing)->forceFill([
            'id' => $id,
            'title' => $title,
            'price' => $price,
            'type' => $type,
            'status' => $status,
            'address' => 'Main Road',
            'details' => ['brand' => 'Yamaha', 'model' => 'FZ', 'year' => 2020, 'kilometres' => 15000, 'condition' => 'good'],
        ]);

        return $listing
            ->setRelation('category', $category)
            ->setRelation('city', $city)
            ->setRelation('seller', new User(['name' => 'Ramesh Karki']))
            ->setRelation('images', collect($pictures)->map(fn (string $name): object => (object) [
                'url' => asset("images/sample-{$name}"),
                'thumbnail_url' => asset("images/sample-{$name}"),
            ]));
    }
}
