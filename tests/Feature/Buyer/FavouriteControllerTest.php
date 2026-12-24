<?php

namespace Tests\Feature\Buyer;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavouriteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_script_can_save_a_listing_twice_without_a_duplicate(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->approved()->create();

        $this->actingAs($buyer)->postJson(route('buyer.favourites.store', $listing));
        $response = $this->actingAs($buyer)->postJson(route('buyer.favourites.store', $listing));

        $response->assertOk()->assertExactJson(['saved' => true]);
        $this->assertDatabaseCount('favourites', 1);
        $this->assertDatabaseHas('favourites', ['user_id' => $buyer->id, 'listing_id' => $listing->id]);
    }

    public function test_script_can_remove_only_the_buyers_own_favourite(): void
    {
        $listing = Listing::factory()->approved()->create();
        [$buyer, $otherBuyer] = User::factory()->count(2)->create();
        $listing->favouritedBy()->attach([$buyer->id, $otherBuyer->id]);

        $response = $this->actingAs($buyer)->deleteJson(route('buyer.favourites.destroy', $listing));

        $response->assertOk()->assertExactJson(['saved' => false]);
        $this->assertDatabaseMissing('favourites', ['user_id' => $buyer->id]);
        $this->assertDatabaseHas('favourites', ['user_id' => $otherBuyer->id]);
    }

    public function test_saving_without_javascript_returns_to_the_page(): void
    {
        $listing = Listing::factory()->approved()->create();

        $response = $this->actingAs(User::factory()->create())
            ->from(route('listings.show', $listing))
            ->post(route('buyer.favourites.store', $listing));

        $response->assertRedirect(route('listings.show', $listing))->assertSessionHas('status', 'Saved to your favourites.');
    }

    public function test_guests_and_sellers_cannot_save(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->postJson(route('buyer.favourites.store', $listing))->assertUnauthorized();
        $this->actingAs(User::factory()->seller()->create())->postJson(route('buyer.favourites.store', $listing))->assertForbidden();

        $this->assertDatabaseEmpty('favourites');
    }

    public function test_pending_listing_cannot_be_saved(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('buyer.favourites.store', Listing::factory()->create()))
            ->assertNotFound();

        $this->assertDatabaseEmpty('favourites');
    }

    public function test_favourites_page_keeps_sold_listings_but_hides_unapproved_ones(): void
    {
        $buyer = User::factory()->create();
        $buyer->favourites()->attach([
            Listing::factory()->sold()->create(['title' => 'Sold phone'])->id,
            Listing::factory()->create(['title' => 'Edited laptop'])->id,
        ]);
        Listing::factory()->approved()->create(['title' => 'Not saved']);

        $response = $this->actingAs($buyer)->get(route('buyer.favourites.index'));

        $response->assertOk()->assertSee('Sold phone')->assertDontSee('Edited laptop')->assertDontSee('Not saved');
    }

    public function test_empty_favourites_page_explains_how_to_save(): void
    {
        $this->actingAs(User::factory()->create())->get(route('buyer.favourites.index'))->assertOk()->assertSee('Nothing saved yet');
    }
}
