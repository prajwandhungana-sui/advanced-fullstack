<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->seller(),
            'category_id' => Category::factory(),
            'city_id' => City::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'price' => fake()->numberBetween(1000, 5000000),
            'type' => ListingType::Sale,
            'address' => fake()->streetAddress(),
            'details' => [],
            'status' => ListingStatus::Pending,
        ];
    }

    /**
     * Indicate that an admin has approved the listing.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ListingStatus::Approved,
        ]);
    }

    /**
     * Indicate that the item has been sold.
     */
    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ListingStatus::Sold,
        ]);
    }
}
