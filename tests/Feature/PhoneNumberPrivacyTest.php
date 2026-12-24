<?php

namespace Tests\Feature;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PhoneNumberPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private const string PHONE = '9812345670';

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->listing = Listing::factory()
            ->for(User::factory()->seller()->create(['phone' => self::PHONE]), 'seller')
            ->approved()
            ->create();
    }

    public function test_visitor_never_receives_the_number(): void
    {
        $this->assertNumberIsMissingFrom([
            route('home'),
            route('listings.index'),
            route('listings.show', $this->listing),
            route('login', ['listing' => $this->listing->id]),
            route('register', ['listing' => $this->listing->id]),
        ]);
    }

    #[TestWith([EnquiryStatus::Pending])]
    #[TestWith([EnquiryStatus::Declined])]
    #[TestWith([EnquiryStatus::Cancelled])]
    public function test_buyer_without_an_accepted_enquiry_never_receives_the_number(EnquiryStatus $status): void
    {
        $buyer = User::factory()->create();
        $buyer->favourites()->attach($this->listing);
        Enquiry::factory()->for($buyer, 'buyer')->for($this->listing)->create(['status' => $status]);
        // Another buyer's accepted enquiry must make no difference.
        Enquiry::factory()->for($this->listing)->create(['status' => EnquiryStatus::Accepted]);

        $this->actingAs($buyer)->assertNumberIsMissingFrom([
            route('home'),
            route('listings.index'),
            route('listings.show', $this->listing),
            route('buyer.dashboard'),
            route('buyer.favourites.index'),
            route('buyer.enquiries.index'),
        ]);
    }

    public function test_other_sellers_never_receive_the_number(): void
    {
        $this->actingAs(User::factory()->seller()->create())->assertNumberIsMissingFrom([
            route('listings.index'),
            route('listings.show', $this->listing),
            route('seller.enquiries.index'),
        ]);
    }

    public function test_number_is_left_out_when_a_user_becomes_json(): void
    {
        $this->assertStringNotContainsString(self::PHONE, $this->listing->load('seller')->toJson());
    }

    /**
     * @param  list<string>  $addresses
     */
    private function assertNumberIsMissingFrom(array $addresses): void
    {
        foreach ($addresses as $address) {
            $this->get($address)->assertOk()->assertDontSee(self::PHONE);
        }
    }
}
