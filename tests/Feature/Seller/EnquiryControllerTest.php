<?php

namespace Tests\Feature\Seller;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_sees_only_enquiries_about_their_own_listings(): void
    {
        $enquiry = Enquiry::factory()->create(['message' => 'Can I visit on Saturday?']);
        Enquiry::factory()->create(['message' => 'A question for someone else']);

        $response = $this->actingAs($enquiry->listing->seller)->get(route('seller.enquiries.index'));

        $response->assertOk()
            ->assertSee('Enquiries (1)')
            ->assertSee('Can I visit on Saturday?')
            ->assertDontSee('A question for someone else');
    }

    public function test_accepting_shares_the_phone_number_with_that_buyer_only(): void
    {
        $enquiry = Enquiry::factory()->create();
        $listing = $enquiry->listing;
        $listing->forceFill(['status' => 'approved'])->save();
        $phone = $listing->seller->phone;

        $this->actingAs($listing->seller)
            ->put(route('seller.enquiries.update', $enquiry), ['status' => 'accepted'])
            ->assertSessionHas('status', "Accepted. {$enquiry->buyer->name} can now see your phone number.");

        $this->actingAs($enquiry->buyer)->get(route('listings.show', $listing))->assertOk()->assertSee($phone);
        $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertOk()->assertDontSee($phone);
    }

    public function test_seller_can_decline(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->actingAs($enquiry->listing->seller)->put(route('seller.enquiries.update', $enquiry), ['status' => 'declined']);

        $this->assertSame(EnquiryStatus::Declined, $enquiry->refresh()->status);
    }

    public function test_cancelled_enquiry_cannot_be_accepted(): void
    {
        $enquiry = Enquiry::factory()->create(['status' => EnquiryStatus::Cancelled]);

        $response = $this->actingAs($enquiry->listing->seller)->put(route('seller.enquiries.update', $enquiry), ['status' => 'accepted']);

        $response->assertSessionHas('error', "{$enquiry->buyer->name} cancelled this enquiry.");
        $this->assertSame(EnquiryStatus::Cancelled, $enquiry->refresh()->status);
    }

    public function test_seller_cannot_cancel_for_the_buyer(): void
    {
        $enquiry = Enquiry::factory()->create();

        $response = $this->actingAs($enquiry->listing->seller)->put(route('seller.enquiries.update', $enquiry), ['status' => 'cancelled']);

        $response->assertSessionHasErrors('status');
        $this->assertSame(EnquiryStatus::Pending, $enquiry->refresh()->status);
    }

    public function test_another_sellers_enquiry_looks_missing(): void
    {
        $enquiry = Enquiry::factory()->create();

        $this->actingAs(User::factory()->seller()->create())
            ->put(route('seller.enquiries.update', $enquiry), ['status' => 'accepted'])
            ->assertNotFound();

        $this->assertSame(EnquiryStatus::Pending, $enquiry->refresh()->status);
    }
}
