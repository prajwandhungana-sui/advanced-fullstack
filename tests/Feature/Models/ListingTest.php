<?php

namespace Tests\Feature\Models;

use App\Enums\ListingStatus;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_listing_waits_for_approval_and_keeps_its_details(): void
    {
        $listing = Listing::factory()->create(['details' => ['bedrooms' => 2, 'parking' => true]])->fresh();

        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertSame(['bedrooms' => 2, 'parking' => true], $listing->details);
    }

    public function test_deleting_a_listing_removes_its_images_enquiries_and_favourites(): void
    {
        $listing = Listing::factory()->has(ListingImage::factory(), 'images')->has(Enquiry::factory())->create();
        $listing->favouritedBy()->attach(User::factory()->create());

        $listing->delete();

        $this->assertDatabaseEmpty('listing_images');
        $this->assertDatabaseEmpty('enquiries');
        $this->assertDatabaseEmpty('favourites');
    }

    public function test_a_user_cannot_save_the_same_listing_twice(): void
    {
        $listing = Listing::factory()->create();
        $buyer = User::factory()->create();
        $buyer->favourites()->attach($listing);

        $this->expectException(UniqueConstraintViolationException::class);

        $buyer->favourites()->attach($listing);
    }
}
