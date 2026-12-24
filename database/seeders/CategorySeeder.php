<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Add the starting categories. Safe to run more than once, and keeps any
     * names an admin has since changed.
     */
    public function run(): void
    {
        $categories = [
            'room' => 'Room',
            'flat' => 'Flat',
            'land' => 'Land',
            'bike' => 'Bike',
            'electronics' => 'Electronics',
        ];

        foreach ($categories as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
