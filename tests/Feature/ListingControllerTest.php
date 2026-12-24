<?php

namespace Tests\Feature;

use App\Enums\ListingType;
use App\Models\Category;
use App\Models\City;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_browse_page_filters_by_city_category_and_words(): void
    {
        $city = City::factory()->create(['name' => 'Biratnagar']);
        $category = Category::factory()->bike()->create();
        Listing::factory()->approved()->for($city)->for($category)->create(['title' => 'Red scooter']);
        Listing::factory()->approved()->for($city)->for($category)->create(['title' => 'Blue motorbike']);
        Listing::factory()->approved()->for($city)->create(['title' => 'Red sofa']);
        Listing::factory()->approved()->for($category)->create(['title' => 'Red scooter far away']);

        $response = $this->get(route('listings.index', ['city' => 'biratnagar', 'category' => 'bike', 'q' => 'red']));

        $response->assertOk()
            ->assertSee('1 listing')
            ->assertSee('Red scooter')
            ->assertDontSee('Blue motorbike')
            ->assertDontSee('Red sofa')
            ->assertDontSee('Red scooter far away');
    }

    public function test_browse_page_ignores_malformed_filters(): void
    {
        $this->get('/listings?q[]=a&city[]=b&category[]=c')->assertOk();
    }

    public function test_sold_listing_keeps_its_page_without_an_enquiry_form(): void
    {
        $listing = Listing::factory()->sold()->create();

        $response = $this->actingAs(User::factory()->create())->get(route('listings.show', $listing));

        $response->assertOk()->assertSee('This is no longer available.')->assertDontSee('name="message"', false);
    }

    public function test_visitor_is_sent_to_log_in_before_writing(): void
    {
        $listing = Listing::factory()->approved()->create();

        $response = $this->get(route('listings.show', $listing));

        $response->assertOk()
            ->assertSee(route('login', ['listing' => $listing->id]), false)
            ->assertDontSee('name="message"', false);
    }

    public function test_buyer_waiting_for_an_answer_sees_no_second_form_or_phone_number(): void
    {
        $listing = Listing::factory()->approved()->create();
        $enquiry = Enquiry::factory()->for($listing)->create();

        $response = $this->actingAs($enquiry->buyer)->get(route('listings.show', $listing));

        $response->assertOk()
            ->assertSee('Waiting for the seller')
            ->assertDontSee('name="message"', false)
            ->assertDontSee($listing->seller->phone);
    }

    public function test_other_sellers_see_neither_save_nor_enquiry(): void
    {
        $listing = Listing::factory()->approved()->create();

        $response = $this->actingAs(User::factory()->seller()->create())->get(route('listings.show', $listing));

        $response->assertOk()->assertSee('Use a buyer account')->assertDontSee('id="enquiry"', false)->assertDontSee('data-favourite', false);
    }

    public function test_browse_page_filters_by_price_and_sale_or_rent(): void
    {
        Listing::factory()->approved()->create(['title' => 'Cheap scooter', 'price' => 4999]);
        Listing::factory()->approved()->create(['title' => 'Lowest match', 'price' => 5000]);
        Listing::factory()->approved()->create(['title' => 'Highest match', 'price' => 10000]);
        Listing::factory()->approved()->create(['title' => 'Dear laptop', 'price' => 10001]);
        Listing::factory()->approved()->create(['title' => 'Rented room', 'price' => 7000, 'type' => ListingType::Rent]);

        $response = $this->get(route('listings.index', ['min_price' => 5000, 'max_price' => 10000, 'type' => 'sale']));

        $response->assertOk()
            ->assertSee('2 listings')
            ->assertSee(['Lowest match', 'Highest match', 'From Rs 5,000', 'Up to Rs 10,000'])
            ->assertDontSee('Cheap scooter')
            ->assertDontSee('Dear laptop')
            ->assertDontSee('Rented room');
    }

    #[DataProvider('unusableFilters')]
    public function test_browse_page_ignores_unusable_filters(string $query): void
    {
        Listing::factory()->approved()->create(['title' => 'Red scooter']);

        $this->get("/listings?{$query}")->assertOk()->assertSee('Red scooter')->assertDontSee('Remove filter:');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unusableFilters(): array
    {
        return [
            'words as a price' => ['min_price=cheap&max_price=-5'],
            'lists' => ['min_price[]=1&type[]=sale&near[]=1'],
            'unknown type' => ['type=swap'],
            'broken location' => ['near=26.45'],
            'code as a location' => ['near=1,1);drop table listings'],
            'every city' => ['city=all'],
        ];
    }

    public function test_prices_the_wrong_way_round_show_a_message_and_all_prices(): void
    {
        Listing::factory()->approved()->create(['title' => 'Red scooter', 'price' => 50]);

        $this->get(route('listings.index', ['min_price' => 900, 'max_price' => 100]))
            ->assertOk()
            ->assertSee('Lowest price must be less than highest price.')
            ->assertSee('Red scooter');
    }

    public function test_removing_one_filter_keeps_the_others(): void
    {
        City::factory()->create(['name' => 'Pokhara']);
        Category::factory()->bike()->create();

        $response = $this->get(route('listings.index', ['city' => 'pokhara', 'category' => 'bike', 'q' => 'red']));

        $response->assertOk()
            ->assertSee(route('listings.index', ['city' => 'all', 'q' => 'red', 'category' => 'bike']))
            ->assertSee(route('listings.index', ['city' => 'pokhara', 'q' => 'red']));
    }

    public function test_near_me_puts_the_closest_first_and_uses_the_city_centre_without_coordinates(): void
    {
        $biratnagar = City::factory()->create(['name' => 'Biratnagar', 'latitude' => 26.4525, 'longitude' => 87.2718]);
        $kathmandu = City::factory()->create(['name' => 'Kathmandu', 'latitude' => 27.7172, 'longitude' => 85.3240]);
        Listing::factory()->approved()->for($biratnagar)->create(['title' => 'Exact place', 'latitude' => 26.50, 'longitude' => 87.28]);
        Listing::factory()->approved()->for($biratnagar)->create(['title' => 'Only the city']);
        Listing::factory()->approved()->for($kathmandu)->create(['title' => 'Far away flat']);

        $response = $this->get(route('listings.index', ['near' => '26.50,87.28']));

        $response->assertOk()
            ->assertSeeInOrder(['Exact place', 'less than 1 km', 'Only the city', 'City centre', 'about 5 km', 'Far away flat'])
            ->assertSee('Nearest first');
    }

    public function test_script_gets_only_the_results_or_only_the_count(): void
    {
        Listing::factory()->approved()->create(['title' => 'Red scooter']);
        Listing::factory()->approved()->create(['title' => 'Blue sofa']);

        $this->get(route('listings.index', ['q' => 'red']), ['X-Fragment' => 'results'])
            ->assertOk()
            ->assertHeader('Vary', 'X-Fragment')
            ->assertSee('Red scooter')
            ->assertDontSee('Blue sofa')
            ->assertDontSee('<html', false);

        $count = $this->get(route('listings.index', ['q' => 'red']), ['X-Fragment' => 'count'])->assertOk();
        $this->assertSame('1 listing', trim($count->getContent()));
    }

    public function test_load_more_keeps_the_filters(): void
    {
        Listing::factory()->count(13)->approved()->create(['title' => 'Red scooter']);

        $this->get(route('listings.index', ['q' => 'red']))
            ->assertOk()
            ->assertSee('Showing 12 of 13')
            ->assertSee(route('listings.index', ['q' => 'red', 'page' => 2]));
        $this->get(route('listings.index', ['q' => 'red', 'page' => 2]))->assertOk()->assertDontSee('Load more');
    }

    public function test_card_uses_the_small_photo_and_the_listing_page_the_full_one(): void
    {
        $listing = Listing::factory()->approved()->create();
        $listing->images()->create(['path' => 'listings/full.jpg', 'thumbnail_path' => 'listings/thumbnails/small.jpg']);

        $this->get(route('listings.index'))->assertSee('thumbnails/small.jpg')->assertDontSee('full.jpg');
        $this->get(route('listings.show', $listing))->assertSee('listings/full.jpg');
    }

    public function test_card_uses_the_full_photo_when_there_is_no_small_copy(): void
    {
        $listing = Listing::factory()->approved()->create();
        $listing->images()->create(['path' => 'listings/full.jpg']);

        $this->get(route('listings.index'))->assertSee('listings/full.jpg');
    }

    public function test_dates_follow_the_clock_in_nepal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 21:00', 'UTC'));
        $listing = Listing::factory()->approved()->create();

        $this->get(route('listings.show', $listing))->assertSee('on 24 December 2026');
    }
}
