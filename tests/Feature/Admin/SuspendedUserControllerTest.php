<?php

namespace Tests\Feature\Admin;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspendedUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspending_logs_the_user_out_and_hides_their_listings(): void
    {
        $listing = Listing::factory()->approved()->create(['title' => 'Red scooter']);

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.suspended-users.store', $listing->seller));

        $this->actingAs($listing->seller->refresh())
            ->get(route('seller.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => User::SUSPENDED_MESSAGE]);
        $this->assertGuest();
        $this->get(route('listings.index'))->assertOk()->assertDontSee('Red scooter');
        $this->get(route('listings.show', $listing))->assertNotFound();
    }

    public function test_restoring_shows_the_listings_again(): void
    {
        $seller = User::factory()->seller()->suspended()->create();
        Listing::factory()->approved()->for($seller, 'seller')->create(['title' => 'Red scooter']);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.suspended-users.destroy', $seller));

        $this->assertNull($seller->refresh()->suspended_at);
        $this->get(route('listings.index'))->assertOk()->assertSee('Red scooter');
    }

    public function test_admins_cannot_be_suspended(): void
    {
        [$admin, $otherAdmin] = User::factory()->count(2)->admin()->create();

        $this->actingAs($admin)->post(route('admin.suspended-users.store', $admin))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.suspended-users.store', $otherAdmin))->assertForbidden();

        $this->assertNull($admin->refresh()->suspended_at);
        $this->assertNull($otherAdmin->refresh()->suspended_at);
    }

    public function test_sellers_cannot_suspend_anyone(): void
    {
        $buyer = User::factory()->create();

        $this->actingAs(User::factory()->seller()->create())->post(route('admin.suspended-users.store', $buyer))->assertForbidden();

        $this->assertNull($buyer->refresh()->suspended_at);
    }
}
