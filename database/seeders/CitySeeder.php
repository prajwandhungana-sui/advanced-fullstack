<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Add the cities covered by the marketplace. Safe to run more than once.
     */
    public function run(): void
    {
        $cities = [
            ['name' => 'Biratnagar', 'latitude' => 26.4525, 'longitude' => 87.2718],
            ['name' => 'Kathmandu', 'latitude' => 27.7172, 'longitude' => 85.3240],
            ['name' => 'Pokhara', 'latitude' => 28.2096, 'longitude' => 83.9856],
        ];

        foreach ($cities as $city) {
            City::updateOrCreate(['name' => $city['name']], $city);
        }
    }
}
