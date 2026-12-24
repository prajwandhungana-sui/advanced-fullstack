<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SampleDataSeeder extends Seeder
{
    /**
     * Every sample account uses this password, which anyone can read here.
     * That is why this seeder must never run on the live site.
     */
    public const string PASSWORD = 'sample-pass-1';

    /**
     * Add sample accounts and listings for trying out and showing the site:
     *
     *     php artisan db:seed --class=SampleDataSeeder
     *
     * Running it again adds only what is missing. Existing accounts and
     * listings are left as they are.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Sample data is not allowed in production, because its password is public.');
        }

        $this->call([CitySeeder::class, CategorySeeder::class]);

        $cities = City::all()->keyBy('name');
        $categories = Category::all()->keyBy('slug');
        $sellers = [
            'Biratnagar' => $this->account('Ramesh Karki', 'seller.biratnagar@example.com', UserRole::Seller, $cities['Biratnagar'], '9800000001'),
            'Kathmandu' => $this->account('Sunita Shrestha', 'seller.kathmandu@example.com', UserRole::Seller, $cities['Kathmandu'], '9800000002'),
            'Pokhara' => $this->account('Bishnu Gurung', 'seller.pokhara@example.com', UserRole::Seller, $cities['Pokhara'], '9800000003'),
        ];
        $this->account('Asha Rai', 'buyer.biratnagar@example.com', UserRole::Buyer, $cities['Biratnagar']);
        $this->account('Dipesh Thapa', 'buyer.kathmandu@example.com', UserRole::Buyer, $cities['Kathmandu']);

        foreach ($this->listings() as $index => $sample) {
            $this->listing($sample, $index, $sellers[$sample['city']], $cities[$sample['city']], $categories[$sample['category']]);
        }
    }

    private function account(string $name, string $email, UserRole $role, City $city, ?string $phone = null): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->fill(['name' => $name, 'password' => self::PASSWORD, 'phone' => $phone, 'city_id' => $city->id]);
            $user->role = $role;
            $user->save();
        }

        return $user;
    }

    /**
     * Each listing gets its own copy of the photo, because deleting a listing
     * also deletes its photo files.
     *
     * @param  array<string, mixed>  $sample
     */
    private function listing(array $sample, int $index, User $seller, City $city, Category $category): void
    {
        if ($seller->listings()->where('title', $sample['title'])->exists()) {
            return;
        }

        // Mixes the cities and categories in the list of latest listings.
        $postedAt = now()->subHours(5 + ($index * 7 % 20) * 7);
        $listing = (new Listing)->forceFill([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'city_id' => $city->id,
            'title' => $sample['title'],
            'description' => $sample['description'],
            'price' => $sample['price'],
            'type' => $sample['type'],
            'address' => $sample['address'],
            'latitude' => $sample['place'][0],
            'longitude' => $sample['place'][1],
            'details' => $sample['details'],
            'status' => $sample['status'] ?? ListingStatus::Approved,
            'rejection_reason' => $sample['rejection_reason'] ?? null,
            'created_at' => $postedAt,
            'updated_at' => $postedAt,
        ]);

        DB::transaction(function () use ($listing, $sample): void {
            $listing->save();

            if (isset($sample['photo'])) {
                $path = 'listings/sample-'.Str::slug($sample['title']).'.jpg';
                Storage::disk('public')->put($path, File::get(public_path("images/{$sample['photo']}")));
                $listing->images()->create(['path' => $path]);
            }
        });
    }

    /**
     * Only things the three sample photos really show get a
     * photo. The others look as they do when a seller adds none.
     *
     * @return list<array{city: string, category: string, title: string, description: string, price: int, type: ListingType, address: string, place: array{float, float}, details: array<string, mixed>, photo?: string, status?: ListingStatus, rejection_reason?: string}>
     */
    private function listings(): array
    {
        return [
            // One of each category in Biratnagar.
            [
                'city' => 'Biratnagar', 'category' => 'room', 'type' => ListingType::Rent, 'price' => 6500,
                'title' => 'Furnished room near Traffic Chowk',
                'description' => "Bright first-floor room with a bed, a table and a cupboard. The bathroom is attached.\n\nWater all day. Shops and buses are two minutes away.",
                'address' => 'Traffic Chowk', 'place' => [26.4550, 87.2760],
                'details' => ['furnished' => 'yes', 'attached_bathroom' => 'yes', 'suitable_for' => 'working'],
                'photo' => 'sample-flat.jpg',
            ],
            [
                'city' => 'Biratnagar', 'category' => 'flat', 'type' => ListingType::Rent, 'price' => 18000,
                'title' => '2 bedroom flat on Himalaya Road',
                'description' => 'Second-floor flat with two bedrooms, a kitchen and a balcony. Family house, quiet at night. One month deposit.',
                'address' => 'Himalaya Road', 'place' => [26.4580, 87.2795],
                'details' => ['bedrooms' => 2, 'bathrooms' => 1, 'floor' => 2, 'parking' => 'bike'],
                'photo' => 'sample-flat.jpg',
            ],
            [
                'city' => 'Biratnagar', 'category' => 'land', 'type' => ListingType::Sale, 'price' => 5500000,
                'title' => '1 kattha land in Tankisinuwari',
                'description' => 'Flat land beside a 20 foot road, with electricity and water at the edge. Good for a house.',
                'address' => 'Tankisinuwari', 'place' => [26.4920, 87.2690],
                'details' => ['area' => 1, 'unit' => 'kattha', 'road_access' => 'yes'],
            ],
            [
                'city' => 'Biratnagar', 'category' => 'bike', 'type' => ListingType::Sale, 'price' => 245000,
                'title' => 'Yamaha FZ 2020, single owner',
                'description' => 'Used for the office only and serviced on time. New rear tyre. Tax is paid for this year.',
                'address' => 'Rani, Main Road', 'place' => [26.4310, 87.2740],
                'details' => ['brand' => 'Yamaha', 'model' => 'FZ', 'year' => 2020, 'kilometres' => 21500, 'condition' => 'good'],
                'photo' => 'sample-motorcycle.jpg',
            ],
            [
                'city' => 'Biratnagar', 'category' => 'electronics', 'type' => ListingType::Sale, 'price' => 48000,
                'title' => 'Dell Latitude laptop, 8 GB RAM',
                'description' => 'Core i5 with a 256 GB SSD. The battery lasts about four hours. Charger included.',
                'address' => 'Mahendra Chowk', 'place' => [26.4640, 87.2790],
                'details' => ['brand' => 'Dell', 'model' => 'Latitude 5400', 'condition' => 'good', 'warranty' => 'none'],
                'photo' => 'sample-laptop.jpg',
            ],

            // One of each category in Kathmandu.
            [
                'city' => 'Kathmandu', 'category' => 'room', 'type' => ListingType::Rent, 'price' => 9500,
                'title' => 'Single room for a student in Kirtipur',
                'description' => 'Ten minutes on foot from Tribhuvan University. The kitchen is shared with one other student. Internet is included.',
                'address' => 'Naya Bazar, Kirtipur', 'place' => [27.6790, 85.2830],
                'details' => ['furnished' => 'no', 'attached_bathroom' => 'no', 'suitable_for' => 'students'],
            ],
            [
                'city' => 'Kathmandu', 'category' => 'flat', 'type' => ListingType::Rent, 'price' => 42000,
                'title' => '3 bedroom flat in Baneshwor',
                'description' => "Third-floor flat with morning sun, three bedrooms and two bathrooms.\n\nParking for one car and one bike. Water tank and inverter in the building.",
                'address' => 'New Baneshwor', 'place' => [27.6915, 85.3420],
                'details' => ['bedrooms' => 3, 'bathrooms' => 2, 'floor' => 3, 'parking' => 'car'],
                'photo' => 'sample-flat.jpg',
            ],
            [
                'city' => 'Kathmandu', 'category' => 'land', 'type' => ListingType::Sale, 'price' => 16800000,
                'title' => '4 aana land in Budhanilkantha',
                'description' => 'South-facing land in a residential area with a 13 foot road. The price can be discussed after a visit.',
                'address' => 'Budhanilkantha', 'place' => [27.7780, 85.3620],
                'details' => ['area' => 4, 'unit' => 'aana', 'road_access' => 'yes'],
            ],
            [
                'city' => 'Kathmandu', 'category' => 'bike', 'type' => ListingType::Sale, 'price' => 315000,
                'title' => 'Bajaj Pulsar NS200, 2021 model',
                'description' => 'Smooth engine, new chain and brake pads. A small scratch on the left side. A test ride is possible.',
                'address' => 'Kalanki', 'place' => [27.6935, 85.2815],
                'details' => ['brand' => 'Bajaj', 'model' => 'Pulsar NS200', 'year' => 2021, 'kilometres' => 18200, 'condition' => 'good'],
                'photo' => 'sample-motorcycle.jpg',
            ],
            [
                'city' => 'Kathmandu', 'category' => 'electronics', 'type' => ListingType::Sale, 'price' => 92000,
                'title' => 'Lenovo ThinkPad, 16 GB RAM',
                'description' => 'Core i7 with a 512 GB SSD, used for one year. Bill and box available.',
                'address' => 'Putalisadak', 'place' => [27.7040, 85.3225],
                'details' => ['brand' => 'Lenovo', 'model' => 'ThinkPad E14', 'condition' => 'like_new', 'warranty' => 'over_6_months'],
                'photo' => 'sample-laptop.jpg',
            ],

            // One of each category in Pokhara.
            [
                'city' => 'Pokhara', 'category' => 'room', 'type' => ListingType::Rent, 'price' => 8500,
                'title' => 'Room near Lakeside with attached bathroom',
                'description' => 'Quiet room, five minutes on foot from the lake. Hot water by solar. Suitable for one or two people.',
                'address' => 'Lakeside, Baidam', 'place' => [28.2090, 83.9580],
                'details' => ['furnished' => 'yes', 'attached_bathroom' => 'yes', 'suitable_for' => 'anyone'],
                'photo' => 'sample-flat.jpg',
            ],
            [
                'city' => 'Pokhara', 'category' => 'flat', 'type' => ListingType::Rent, 'price' => 24000,
                'title' => '2 bedroom flat with a mountain view',
                'description' => 'Top-floor flat with a terrace that looks towards Machhapuchhre. Suitable for a small family.',
                'address' => 'Bagar', 'place' => [28.2380, 83.9900],
                'details' => ['bedrooms' => 2, 'bathrooms' => 1, 'floor' => 3, 'parking' => 'bike'],
                'photo' => 'sample-flat.jpg',
            ],
            [
                'city' => 'Pokhara', 'category' => 'land', 'type' => ListingType::Sale, 'price' => 12500000,
                'title' => '5 aana land in Lamachaur',
                'description' => 'Level land close to the school, with a gravel road to the plot. Drinking water line nearby.',
                'address' => 'Lamachaur', 'place' => [28.2640, 83.9720],
                'details' => ['area' => 5, 'unit' => 'aana', 'road_access' => 'yes'],
            ],
            [
                'city' => 'Pokhara', 'category' => 'bike', 'type' => ListingType::Sale, 'price' => 265000,
                'title' => 'Honda Hornet 2019, well kept',
                'description' => 'Second owner. Ridden mostly inside the city. Both keys and all papers are available.',
                'address' => 'Mahendrapul', 'place' => [28.2210, 83.9890],
                'details' => ['brand' => 'Honda', 'model' => 'CB Hornet 160R', 'year' => 2019, 'kilometres' => 27400, 'condition' => 'good'],
                'photo' => 'sample-motorcycle.jpg',
            ],
            [
                'city' => 'Pokhara', 'category' => 'electronics', 'type' => ListingType::Sale, 'price' => 34500,
                'title' => 'Samsung 43 inch TV',
                'description' => 'Full HD smart TV with its remote and wall mount. Selling because we are moving.',
                'address' => 'Prithvi Chowk', 'place' => [28.2050, 83.9960],
                'details' => ['brand' => 'Samsung', 'model' => '43 inch Full HD', 'condition' => 'good', 'warranty' => 'none'],
            ],

            // The other statuses, to show what the seller and the admin see.
            [
                'city' => 'Kathmandu', 'category' => 'electronics', 'type' => ListingType::Sale, 'price' => 58000,
                'title' => 'HP Pavilion laptop for students',
                'description' => 'Core i5 with 8 GB RAM. Good for study and office work. The bag is included.',
                'address' => 'New Road', 'place' => [27.7035, 85.3110],
                'details' => ['brand' => 'HP', 'model' => 'Pavilion 14', 'condition' => 'good', 'warranty' => 'under_6_months'],
                'photo' => 'sample-laptop.jpg', 'status' => ListingStatus::Pending,
            ],
            [
                'city' => 'Pokhara', 'category' => 'bike', 'type' => ListingType::Sale, 'price' => 145000,
                'title' => 'Hero Splendor 2016, needs a service',
                'description' => 'Runs every day but needs a service soon. The price is low for that reason.',
                'address' => 'Chipledhunga', 'place' => [28.2240, 83.9870],
                'details' => ['brand' => 'Hero', 'model' => 'Splendor', 'year' => 2016, 'kilometres' => 52000, 'condition' => 'needs_repair'],
                'status' => ListingStatus::Pending,
            ],
            [
                'city' => 'Biratnagar', 'category' => 'land', 'type' => ListingType::Sale, 'price' => 100,
                'title' => '10 dhur land near the ring road',
                'description' => 'Land for sale. Ask me for the price.',
                'address' => 'Ring Road', 'place' => [26.4700, 87.2900],
                'details' => ['area' => 10, 'unit' => 'dhur', 'road_access' => 'no'],
                'status' => ListingStatus::Rejected, 'rejection_reason' => 'Write the real price, not Rs 100.',
            ],
            [
                'city' => 'Biratnagar', 'category' => 'bike', 'type' => ListingType::Sale, 'price' => 178000,
                'title' => 'Honda Shine 2018',
                'description' => 'Good mileage and regular service.',
                'address' => 'Bargachhi', 'place' => [26.4760, 87.2770],
                'details' => ['brand' => 'Honda', 'model' => 'CB Shine', 'year' => 2018, 'kilometres' => 34000, 'condition' => 'fair'],
                'photo' => 'sample-motorcycle.jpg', 'status' => ListingStatus::Sold,
            ],
            [
                'city' => 'Kathmandu', 'category' => 'room', 'type' => ListingType::Rent, 'price' => 12000,
                'title' => 'Room for a small family in Koteshwor',
                'description' => 'Large room with a separate kitchen space on the ground floor.',
                'address' => 'Koteshwor', 'place' => [27.6780, 85.3490],
                'details' => ['furnished' => 'no', 'attached_bathroom' => 'yes', 'suitable_for' => 'family'],
                'photo' => 'sample-flat.jpg', 'status' => ListingStatus::Rented,
            ],
        ];
    }
}
