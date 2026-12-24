<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'slug' => fn (array $attributes): string => Str::slug($attributes['name']),
        ];
    }

    /**
     * Indicate that this is the bike category, which has extra fields.
     */
    public function bike(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Bike',
            'slug' => 'bike',
        ]);
    }
}
