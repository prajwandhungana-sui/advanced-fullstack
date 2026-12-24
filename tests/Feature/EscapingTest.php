<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EscapingTest extends TestCase
{
    use RefreshDatabase;

    private const string CODE = '"><script>alert(1)</script>';

    public function test_text_typed_by_users_is_never_run_as_code(): void
    {
        $city = City::factory()->create();
        $buyer = User::factory()->for($city)->create(['name' => self::CODE]);
        $seller = User::factory()->seller()->for($city)->create(['name' => self::CODE]);
        $text = [
            'title' => self::CODE,
            'description' => self::CODE,
            'address' => self::CODE,
            'details' => ['brand' => self::CODE],
        ];
        $category = Category::factory()->bike()->create();
        $live = Listing::factory()->for($seller, 'seller')->for($category)->for($city)->approved()->create($text);
        $waiting = Listing::factory()->for($seller, 'seller')->for($category)->for($city)->create($text);
        $waiting->forceFill(['rejection_reason' => self::CODE])->save();
        $buyer->favourites()->attach($live);
        Enquiry::factory()->for($buyer, 'buyer')->for($live)->create(['message' => self::CODE]);

        $this->assertEscapedOn([
            route('home'),
            route('listings.index', ['city' => 'all', 'q' => self::CODE]),
            route('listings.show', $live),
            route('login', ['listing' => $live->id]),
        ]);
        $this->actingAs($buyer)->assertEscapedOn([
            route('buyer.dashboard'),
            route('buyer.favourites.index'),
            route('buyer.enquiries.index'),
            route('listings.show', $live),
        ]);
        $this->actingAs($seller)->assertEscapedOn([
            route('seller.dashboard'),
            route('seller.listings.index'),
            route('seller.listings.edit', $live),
            route('seller.enquiries.index'),
            route('listings.show', $waiting),
        ]);
        $this->actingAs(User::factory()->admin()->create())->assertEscapedOn([
            route('admin.listings.index'),
            route('admin.listings.show', $waiting),
            route('admin.users.index', ['q' => 'script']),
        ]);
    }

    /**
     * @param  list<string>  $addresses
     */
    private function assertEscapedOn(array $addresses): void
    {
        foreach ($addresses as $address) {
            $this->get($address)
                ->assertOk()
                ->assertSee('&lt;script&gt;alert(1)', false)
                ->assertDontSee('<script>alert(1)', false);
        }
    }
}
