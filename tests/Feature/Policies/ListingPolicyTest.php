<?php

namespace Tests\Feature\Policies;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ListingPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_everyone_can_view_an_approved_listing(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->assertTrue(Gate::forUser(null)->allows('view', $listing));
        $this->assertTrue(User::factory()->create()->can('view', $listing));
    }

    public function test_only_the_owner_and_admins_can_view_a_pending_listing(): void
    {
        $listing = Listing::factory()->create();

        $this->assertTrue($listing->seller->can('view', $listing));
        $this->assertTrue(User::factory()->admin()->create()->can('view', $listing));
        $this->assertFalse(Gate::forUser(null)->allows('view', $listing));
        $this->assertFalse(User::factory()->create()->can('view', $listing));
        $this->assertFalse(User::factory()->seller()->create()->can('view', $listing));
    }

    public function test_only_the_owner_can_update_or_delete(): void
    {
        $listing = Listing::factory()->approved()->create();
        $otherSeller = User::factory()->seller()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($listing->seller->can('update', $listing));
        $this->assertTrue($listing->seller->can('delete', $listing));
        $this->assertFalse($otherSeller->can('update', $listing));
        $this->assertFalse($otherSeller->can('delete', $listing));
        $this->assertFalse($admin->can('update', $listing));
        $this->assertFalse($admin->can('delete', $listing));
    }

    public function test_owner_can_delete_but_not_edit_a_sold_listing(): void
    {
        $listing = Listing::factory()->sold()->create();

        $this->assertFalse($listing->seller->can('update', $listing));
        $this->assertTrue($listing->seller->can('delete', $listing));
    }
}
