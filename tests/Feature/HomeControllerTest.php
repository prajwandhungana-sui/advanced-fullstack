<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_sees_only_approved_listings_from_every_city(): void
    {
        Listing::factory()->approved()->create(['title' => 'Red scooter']);
        Listing::factory()->approved()->create(['title' => 'Quiet room']);
        Listing::factory()->create(['title' => 'Unchecked laptop']);
        Listing::factory()->sold()->create(['title' => 'Sold phone']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Latest in all cities')
            ->assertSee('Red scooter')
            ->assertSee('Quiet room')
            ->assertDontSee('Unchecked laptop')
            ->assertDontSee('Sold phone');
    }

    public function test_signed_in_user_starts_with_their_own_city(): void
    {
        $user = User::factory()->for(City::factory()->state(['name' => 'Pokhara']))->create();
        Listing::factory()->approved()->for($user->city)->create(['title' => 'Lakeside room']);
        Listing::factory()->approved()->create(['title' => 'Far away flat']);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk()
            ->assertSee('data-city="pokhara"', false)
            ->assertSee('Lakeside room')
            ->assertDontSee('Far away flat');
    }

    public function test_script_gets_only_the_latest_listings_of_the_chosen_city(): void
    {
        $city = City::factory()->create(['name' => 'Biratnagar']);
        Listing::factory()->approved()->for($city)->create(['title' => 'Red scooter']);
        Listing::factory()->approved()->create(['title' => 'Far away flat']);

        $response = $this->get(route('home', ['city' => 'biratnagar']), ['X-Fragment' => 'latest']);

        $response->assertOk()
            ->assertHeader('Vary', 'X-Fragment')
            ->assertSee('Latest in Biratnagar')
            ->assertSee('Red scooter')
            ->assertDontSee('Far away flat')
            ->assertDontSee('<html', false);
    }

    public function test_city_without_listings_offers_all_cities(): void
    {
        City::factory()->create(['name' => 'Pokhara']);

        $response = $this->get(route('home', ['city' => 'pokhara']));

        $response->assertOk()->assertSee('No listings in Pokhara yet.')->assertSee('See listings in all cities');
    }

    public function test_unknown_or_malformed_city_shows_all_cities(): void
    {
        $this->get('/?city=nowhere')->assertOk()->assertSee('Latest in all cities');
        $this->get('/?city[]=pokhara')->assertOk()->assertSee('Latest in all cities');
    }

    public function test_post_a_listing_leads_visitors_to_seller_signup_and_sellers_to_the_form(): void
    {
        $this->get(route('home'))->assertSee('kinbech-logo.webp')->assertSee(route('register', ['role' => 'seller']));
        $this->get(route('register', ['role' => 'seller']))->assertSeeHtmlInOrder(['value="seller"', 'checked', 'Sell or let']);

        $this->actingAs(User::factory()->seller()->create())->get(route('home'))->assertSee(route('seller.listings.create'));
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Post a listing');
    }
}
