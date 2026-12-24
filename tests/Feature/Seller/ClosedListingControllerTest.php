<?php

namespace Tests\Feature\Seller;

use App\Enums\ListingStatus;
use App\Enums\ListingType;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ClosedListingControllerTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([ListingType::Sale, ListingStatus::Sold])]
    #[TestWith([ListingType::Rent, ListingStatus::Rented])]
    public function test_live_listing_is_marked_by_its_type(ListingType $type, ListingStatus $expectedStatus): void
    {
        $listing = Listing::factory()->approved()->create(['type' => $type]);

        $response = $this->actingAs($listing->seller)->post(route('seller.closed-listings.store', $listing));

        $response->assertRedirect(route('seller.listings.index'));
        $this->assertSame($expectedStatus, $listing->refresh()->status);
    }

    public function test_pending_listing_cannot_skip_approval_by_being_sold(): void
    {
        $listing = Listing::factory()->create();

        $this->actingAs($listing->seller)->post(route('seller.closed-listings.store', $listing))->assertForbidden();

        $this->assertSame(ListingStatus::Pending, $listing->refresh()->status);
    }

    public function test_another_seller_cannot_close_the_listing(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->actingAs(User::factory()->seller()->create())->post(route('seller.closed-listings.store', $listing))->assertForbidden();

        $this->assertSame(ListingStatus::Approved, $listing->refresh()->status);
    }
}
