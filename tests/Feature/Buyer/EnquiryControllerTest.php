<?php

namespace Tests\Feature\Buyer;

use App\Enums\EnquiryStatus;
use App\Enums\ListingStatus;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EnquiryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_send_an_enquiry(): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->approved()->create();

        $response = $this->actingAs($buyer)->post(route('buyer.enquiries.store', $listing), ['message' => 'Is it available?']);

        $response->assertRedirect(route('listings.show', $listing).'#enquiry');
        $this->assertDatabaseHas('enquiries', [
            'listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'message' => 'Is it available?',
            'status' => 'pending',
        ]);
    }

    public function test_message_is_required_and_the_buyer_returns_to_the_form(): void
    {
        $listing = Listing::factory()->approved()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('buyer.enquiries.store', $listing), ['message' => '  ']);

        $response->assertRedirect(route('listings.show', $listing).'#enquiry')->assertSessionHasErrors(['message' => 'Write a message.']);
        $this->assertDatabaseEmpty('enquiries');
    }

    #[TestWith([EnquiryStatus::Pending, 1])]
    #[TestWith([EnquiryStatus::Accepted, 1])]
    #[TestWith([EnquiryStatus::Declined, 2])]
    #[TestWith([EnquiryStatus::Cancelled, 2])]
    public function test_buyer_can_write_again_only_after_a_decline_or_cancel(EnquiryStatus $status, int $expectedCount): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->approved()->create();
        Enquiry::factory()->for($buyer, 'buyer')->for($listing)->create(['status' => $status]);

        $this->actingAs($buyer)->post(route('buyer.enquiries.store', $listing), ['message' => 'Hello again']);

        $this->assertDatabaseCount('enquiries', $expectedCount);
    }

    public function test_sold_and_pending_listings_take_no_enquiries(): void
    {
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post(route('buyer.enquiries.store', Listing::factory()->sold()->create()), ['message' => 'Hello'])
            ->assertSessionHas('error', 'This listing no longer takes enquiries.');
        $this->actingAs($buyer)->post(route('buyer.enquiries.store', Listing::factory()->create()), ['message' => 'Hello'])
            ->assertNotFound();

        $this->assertDatabaseEmpty('enquiries');
    }

    public function test_seller_cannot_send_an_enquiry(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->actingAs($listing->seller)->post(route('buyer.enquiries.store', $listing), ['message' => 'Hello'])->assertForbidden();
    }

    public function test_buyer_can_cancel_a_waiting_enquiry(): void
    {
        $enquiry = Enquiry::factory()->create();

        $response = $this->actingAs($enquiry->buyer)->delete(route('buyer.enquiries.destroy', $enquiry));

        $response->assertSessionHas('status', 'Enquiry cancelled.');
        $this->assertSame(EnquiryStatus::Cancelled, $enquiry->refresh()->status);
    }

    public function test_answered_enquiry_cannot_be_cancelled(): void
    {
        $enquiry = Enquiry::factory()->create(['status' => EnquiryStatus::Accepted]);

        $response = $this->actingAs($enquiry->buyer)->delete(route('buyer.enquiries.destroy', $enquiry));

        $response->assertSessionHas('error', 'This enquiry was already accepted.');
        $this->assertSame(EnquiryStatus::Accepted, $enquiry->refresh()->status);
    }

    public function test_another_buyers_enquiry_looks_missing(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('buyer.enquiries.destroy', $enquiry))->assertNotFound();

        $this->assertSame(EnquiryStatus::Pending, $enquiry->refresh()->status);
    }

    public function test_sent_enquiries_show_the_phone_number_only_when_accepted(): void
    {
        $buyer = User::factory()->create();
        $accepted = Enquiry::factory()->for($buyer, 'buyer')->for(Listing::factory()->approved())->create(['status' => EnquiryStatus::Accepted]);
        $waiting = Enquiry::factory()->for($buyer, 'buyer')->for(Listing::factory()->approved())->create();
        $otherBuyers = Enquiry::factory()->create(['status' => EnquiryStatus::Accepted]);

        $response = $this->actingAs($buyer)->get(route('buyer.enquiries.index'));

        $response->assertOk()
            ->assertSee($accepted->listing->seller->phone)
            ->assertSee($waiting->listing->title)
            ->assertDontSee($waiting->listing->seller->phone)
            ->assertDontSee($otherBuyers->listing->seller->phone);
    }

    public function test_suspended_sellers_phone_number_is_hidden_again(): void
    {
        $listing = Listing::factory()->approved()->for(User::factory()->seller()->suspended(), 'seller')->create();
        $enquiry = Enquiry::factory()->for($listing)->create(['status' => EnquiryStatus::Accepted]);

        $response = $this->actingAs($enquiry->buyer)->get(route('buyer.enquiries.index'));

        $response->assertOk()->assertDontSee($listing->seller->phone);
    }

    public function test_buyer_cannot_flood_sellers_with_enquiries(): void
    {
        $this->actingAs(User::factory()->create());
        $listing = Listing::factory()->approved()->create();
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('buyer.enquiries.store', $listing), ['message' => 'Hello'])->assertRedirect();
        }

        $this->post(route('buyer.enquiries.store', $listing), ['message' => 'Hello'])->assertTooManyRequests();
    }

    #[TestWith([ListingStatus::Pending])]
    #[TestWith([ListingStatus::Rejected])]
    public function test_unapproved_changes_stay_hidden_from_buyers_who_already_wrote(ListingStatus $status): void
    {
        $buyer = User::factory()->create();
        $listing = Listing::factory()->create(['title' => 'Swapped title', 'price' => 98765, 'status' => $status]);
        ListingImage::factory()->for($listing)->create(['path' => 'listings/swapped.jpg']);
        Enquiry::factory()->for($buyer, 'buyer')->for($listing)->create(['message' => 'Is the bike still here?']);

        $response = $this->actingAs($buyer)->get(route('buyer.enquiries.index'));

        $response->assertOk()
            ->assertSee('Listing not public at the moment')
            ->assertSee('Is the bike still here?')
            ->assertDontSee(['Swapped title', '98,765', 'swapped.jpg']);
    }
}
