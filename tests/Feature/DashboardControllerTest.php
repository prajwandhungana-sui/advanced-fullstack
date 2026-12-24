<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_each_role_is_sent_to_its_own_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertRedirect(route('buyer.dashboard'));
        $this->actingAs(User::factory()->seller()->create())->get(route('dashboard'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_buyer_dashboard_counts_only_their_own_activity(): void
    {
        $buyer = User::factory()->create();
        $buyer->favourites()->attach(Listing::factory()->count(2)->create());
        Enquiry::factory()->for($buyer, 'buyer')->create();
        Enquiry::factory()->create();

        $response = $this->actingAs($buyer)->get(route('buyer.dashboard'));

        $response->assertOk()->assertViewHas('user', fn (User $user): bool => $user->favourites_count === 2
            && $user->enquiries_count === 1);
    }

    public function test_seller_dashboard_counts_only_their_own_listings_and_enquiries(): void
    {
        $seller = User::factory()->seller()->create();
        Enquiry::factory()->for(Listing::factory()->for($seller, 'seller'))->create();
        Enquiry::factory()->create();

        $response = $this->actingAs($seller)->get(route('seller.dashboard'));

        $response->assertOk()
            ->assertViewHas('user', fn (User $user): bool => $user->listings_count === 1 && $user->pending_listings_count === 1)
            ->assertViewHas('newEnquiriesCount', 1);
    }

    public function test_admin_dashboard_shows_site_totals(): void
    {
        Listing::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('pendingListingsCount', 1)
            ->assertViewHas('sellersCount', 1)
            ->assertViewHas('buyersCount', 0);
    }

    public function test_escapes_the_user_name(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);

        $response = $this->actingAs($user)->get(route('buyer.dashboard'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(1)', false)
            ->assertDontSee('<script>alert(1)', false);
    }
}
