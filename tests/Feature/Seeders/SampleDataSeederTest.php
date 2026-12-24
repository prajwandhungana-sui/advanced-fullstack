<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SampleDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_every_city_has_a_live_listing_in_every_category(): void
    {
        $this->seed(SampleDataSeeder::class);

        foreach (City::all() as $city) {
            foreach (Category::all() as $category) {
                $this->assertTrue(
                    Listing::approved()->whereBelongsTo($city)->whereBelongsTo($category)->exists(),
                    "No {$category->name} in {$city->name}.",
                );
            }
        }
    }

    public function test_every_listing_answers_the_questions_of_its_category(): void
    {
        $this->seed(SampleDataSeeder::class);

        foreach (Listing::with('category')->get() as $listing) {
            $this->assertCount(count($listing->category->detailFields()), $listing->detailRows(), $listing->title);
        }
    }

    public function test_running_twice_adds_nothing_and_keeps_changes(): void
    {
        $this->seed(SampleDataSeeder::class);
        User::firstWhere('email', 'buyer.kathmandu@example.com')->update(['name' => 'New Name']);
        $counts = fn (): array => [User::count(), Listing::count(), ListingImage::count(), count(Storage::disk('public')->allFiles())];
        $before = $counts();

        $this->seed(SampleDataSeeder::class);

        $this->assertSame($before, $counts());
        $this->assertDatabaseHas('users', ['email' => 'buyer.kathmandu@example.com', 'name' => 'New Name']);
    }

    public function test_every_photo_has_its_own_file(): void
    {
        $this->seed(SampleDataSeeder::class);

        $paths = ListingImage::pluck('path');

        $this->assertNotEmpty($paths);
        $this->assertCount($paths->count(), $paths->unique());
        Storage::disk('public')->assertExists($paths->all());
    }

    public function test_sample_accounts_can_log_in(): void
    {
        $this->seed(SampleDataSeeder::class);

        $this->post(route('login.store'), ['email' => 'seller.pokhara@example.com', 'password' => SampleDataSeeder::PASSWORD]);

        $this->assertAuthenticatedAs(User::firstWhere('email', 'seller.pokhara@example.com'));
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new SampleDataSeeder)->run();
            $this->fail('The seeder ran in production.');
        } catch (RuntimeException) {
            $this->assertDatabaseEmpty('users');
            $this->assertDatabaseEmpty('listings');
        }
    }
}
