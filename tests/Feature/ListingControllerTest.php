<?php

namespace Tests\Feature;

use App\Enums\ListingType;
use App\Models\Category;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_browse_page_shows_only_approved_listings(): void
    {
        Listing::factory()->approved()->create(['title' => 'Red scooter']);
        Listing::factory()->create(['title' => 'Unchecked laptop']);

        $response = $this->get(route('listings.index'));

        $response->assertOk()->assertSee('Red scooter')->assertDontSee('Unchecked laptop');
    }

    public function test_listing_page_shows_price_and_category_details(): void
    {
        $listing = Listing::factory()->approved()->for(Category::factory()->bike())->create([
            'price' => 1250000,
            'type' => ListingType::Sale,
            'details' => ['brand' => 'Yamaha', 'condition' => 'like_new'],
        ]);

        $response = $this->get(route('listings.show', $listing));

        $response->assertOk()->assertSee('Rs 12,50,000')->assertSee('Yamaha')->assertSee('Like new');
    }

    public function test_listing_page_never_shows_the_sellers_phone_number(): void
    {
        $listing = Listing::factory()->approved()->create();

        $response = $this->get(route('listings.show', $listing));

        $response->assertOk()->assertDontSee($listing->seller->phone);
    }

    public function test_land_page_warns_about_ownership_documents(): void
    {
        $listing = Listing::factory()->approved()->for(Category::factory()->state(['slug' => 'land']))->create();

        $this->get(route('listings.show', $listing))->assertOk()->assertSee('Check the ownership documents yourself');
    }

    public function test_pending_listing_looks_missing_to_visitors(): void
    {
        $this->get(route('listings.show', Listing::factory()->create()))->assertNotFound();
    }

    public function test_escapes_text_written_by_the_seller(): void
    {
        $listing = Listing::factory()->approved()->create([
            'title' => '<script>alert(1)</script>',
            'description' => '<script>alert(2)</script>',
        ]);

        $response = $this->get(route('listings.show', $listing));

        $response->assertOk()->assertDontSee('<script>alert(', false)->assertSee('&lt;script&gt;alert(2)', false);
    }
}
