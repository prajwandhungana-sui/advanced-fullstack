<?php

namespace Tests\Feature\Admin;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ListingReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_queue(): void
    {
        $this->get(route('admin.listings.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->seller()->create())->get(route('admin.listings.index'))->assertForbidden();
    }

    public function test_queue_shows_waiting_listings_oldest_first(): void
    {
        Listing::factory()->create(['title' => 'Newer sofa', 'updated_at' => now()->subHour()]);
        Listing::factory()->create(['title' => 'Older bike', 'updated_at' => now()->subDays(2)]);
        Listing::factory()->approved()->create(['title' => 'Live flat']);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.listings.index'));

        $response->assertOk()->assertSeeInOrder(['2 listings to review', 'Older bike', 'Newer sofa'])->assertDontSee('Live flat');
    }

    public function test_approving_publishes_the_listing_and_opens_the_next(): void
    {
        $listing = Listing::factory()->create(['updated_at' => now()->subDay()]);
        $next = Listing::factory()->create();

        $response = $this->review($listing, ['decision' => 'approve']);

        $response->assertRedirect(route('admin.listings.show', $next));
        $this->assertSame(ListingStatus::Approved, $listing->refresh()->status);
        $this->get(route('admin.listings.show', $next))->assertOk()->assertSee('Approved. Next: '.$next->title);
    }

    public function test_seller_sees_the_reason_after_a_rejection(): void
    {
        $listing = Listing::factory()->create();

        $this->review($listing, ['decision' => 'reject', 'reason' => 'The photos do not show the room'])
            ->assertRedirect(route('admin.listings.index'));

        $this->assertSame(ListingStatus::Rejected, $listing->refresh()->status);
        $this->actingAs($listing->seller)->get(route('seller.listings.index'))->assertOk()->assertSee('The photos do not show the room');
    }

    public function test_rejecting_needs_a_reason(): void
    {
        $listing = Listing::factory()->create();

        $this->review($listing, ['decision' => 'reject'])->assertSessionHasErrors(['reason' => 'Give a reason.']);

        $this->assertSame(ListingStatus::Pending, $listing->refresh()->status);
    }

    public function test_listing_edited_after_the_page_was_opened_is_not_approved(): void
    {
        $listing = Listing::factory()->create();
        $openedVersion = $listing->updated_at->toDateTimeString();
        $listing->forceFill(['updated_at' => now()->addMinute()])->save();

        $response = $this->review($listing, ['decision' => 'approve', 'version' => $openedVersion]);

        $response->assertRedirect(route('admin.listings.show', $listing))->assertSessionHas('error', 'This listing has changed. Check it again.');
        $this->assertSame(ListingStatus::Pending, $listing->refresh()->status);
    }

    public function test_listing_reviewed_in_another_tab_keeps_its_first_answer(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->review($listing, ['decision' => 'reject', 'reason' => 'Too late'])->assertSessionHas('status', 'Already reviewed.');

        $this->assertSame(ListingStatus::Approved, $listing->refresh()->status);
    }

    public function test_deleted_listing_returns_the_admin_to_the_queue(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.listings.show', 999))
            ->assertRedirect(route('admin.listings.index'));
    }

    /**
     * @param  array<string, string>  $data
     */
    private function review(Listing $listing, array $data): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())->put(route('admin.listings.update', $listing), [
            'version' => $listing->updated_at->toDateTimeString(),
            ...$data,
        ]);
    }
}
