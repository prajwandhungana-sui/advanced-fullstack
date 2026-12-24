<?php

namespace Tests\Feature\Seller;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_buyer_cannot_open_the_listing_form(): void
    {
        $this->actingAs(User::factory()->create())->get(route('seller.listings.create'))->assertForbidden();
    }

    public function test_index_shows_only_the_sellers_own_listings(): void
    {
        $seller = User::factory()->seller()->create();
        Listing::factory()->for($seller, 'seller')->create(['title' => 'My bike']);
        Listing::factory()->create(['title' => 'Their bike']);

        $response = $this->actingAs($seller)->get(route('seller.listings.index'));

        $response->assertOk()->assertSee('My bike')->assertDontSee('Their bike');
    }

    public function test_form_asks_for_a_category_and_then_shows_its_fields(): void
    {
        Category::factory()->bike()->create();
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->get(route('seller.listings.create'))->assertOk()->assertSee('What are you listing?');
        $this->get(route('seller.listings.create', ['category' => 'bike']))->assertOk()->assertSee('Kilometres driven');
        $this->get(route('seller.listings.create', ['category' => 'boats']))->assertNotFound();
    }

    public function test_form_asks_for_a_category_when_the_address_holds_a_list(): void
    {
        Category::factory()->bike()->create();
        $seller = User::factory()->seller()->create();

        $response = $this->actingAs($seller)->get('/seller/listings/create?category[]=bike');

        $response->assertOk()->assertSee('What are you listing?');
    }

    public function test_seller_can_post_a_bike_with_photos(): void
    {
        $seller = User::factory()->seller()->create();

        $response = $this->actingAs($seller)->post(route('seller.listings.store'), $this->bikeInput([
            'status' => 'approved',
            'photos' => [$this->photo('front.jpg'), $this->photo('side.png')],
        ]));

        $response->assertRedirect(route('seller.listings.index'))->assertSessionHasNoErrors();
        $listing = Listing::sole();
        $this->assertTrue($listing->seller->is($seller));
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertSame('Yamaha', $listing->details['brand']);
        $this->assertCount(2, $listing->images);
        Storage::disk('public')->assertExists($listing->images->pluck('path')->all());
    }

    public function test_ignores_details_that_do_not_belong_to_the_category(): void
    {
        $input = $this->bikeInput();
        $input['details']['bedrooms'] = 3;

        $this->actingAs(User::factory()->seller()->create())->post(route('seller.listings.store'), $input);

        $this->assertArrayNotHasKey('bedrooms', Listing::sole()->details);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_rejects_invalid_input(array $input, string $field, string $message): void
    {
        $response = $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.listings.store'), array_replace_recursive($this->bikeInput(), $input));

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseEmpty('listings');
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'no title' => [['title' => ''], 'title', 'The title field is required.'],
            'free price' => [['price' => 0], 'price', 'The price field must be at least 1.'],
            'unknown category' => [['category_id' => 999999], 'category_id', 'The selected category is invalid.'],
            'unknown type' => [['type' => 'swap'], 'type', 'The selected type is invalid.'],
            'missing category detail' => [['details' => ['brand' => '']], 'details.brand', 'The brand field is required.'],
            'unlisted option' => [['details' => ['condition' => 'magic']], 'details.condition', 'The selected condition is invalid.'],
            'number out of range' => [['details' => ['year' => 1800]], 'details.year', 'The year field must be at least 1950.'],
        ];
    }

    public function test_rejects_files_that_are_not_photos_or_are_too_large(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)
            ->post(route('seller.listings.store'), $this->bikeInput(['photos' => [UploadedFile::fake()->create('shell.php', 5, 'text/x-php')]]))
            ->assertSessionHasErrors(['photos.0' => 'Photos must be JPG, PNG or WebP images.']);
        $this->post(route('seller.listings.store'), [...$this->bikeInput(['category_id' => Category::sole()->id]), 'photos' => [$this->photo('big.jpg')->size(2049)]])
            ->assertSessionHasErrors(['photos.0' => 'Each photo must be 2 MB or smaller.']);

        $this->assertDatabaseEmpty('listings');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_a_sixth_photo_when_posting(): void
    {
        $photos = array_fill(0, 6, $this->photo('photo.jpg'));

        $response = $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.listings.store'), $this->bikeInput(['photos' => $photos]));

        $response->assertSessionHasErrors(['photos' => 'A listing can have up to 5 photos.']);
    }

    public function test_editing_swaps_photos_and_sends_the_listing_for_approval_again(): void
    {
        $listing = $this->bikeListing();
        $removed = ListingImage::factory()->for($listing)->create(['path' => 'listings/old.jpg']);
        ListingImage::factory()->count(4)->for($listing)->create();
        Storage::disk('public')->put('listings/old.jpg', 'x');

        $response = $this->actingAs($listing->seller)->put(route('seller.listings.update', $listing), $this->bikeInput([
            'category_id' => $listing->category_id,
            'title' => 'New title',
            'remove_photos' => [$removed->id],
            'photos' => [$this->photo('new.jpg')],
        ]));

        $response->assertRedirect(route('seller.listings.index'))->assertSessionHasNoErrors();
        $listing->refresh();
        $this->assertSame('New title', $listing->title);
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertCount(5, $listing->images);
        $this->assertModelMissing($removed);
        Storage::disk('public')->assertMissing('listings/old.jpg');
    }

    public function test_editing_cannot_go_over_the_photo_limit(): void
    {
        $listing = $this->bikeListing();
        ListingImage::factory()->count(5)->for($listing)->create();

        $response = $this->actingAs($listing->seller)->put(route('seller.listings.update', $listing), $this->bikeInput([
            'category_id' => $listing->category_id,
            'photos' => [$this->photo('new.jpg')],
        ]));

        $response->assertSessionHasErrors(['photos' => 'A listing can have up to 5 photos.']);
        $this->assertDatabaseCount('listing_images', 5);
    }

    public function test_cannot_remove_a_photo_from_another_listing(): void
    {
        $listing = $this->bikeListing();
        $otherImage = ListingImage::factory()->create();

        $response = $this->actingAs($listing->seller)->put(route('seller.listings.update', $listing), $this->bikeInput([
            'category_id' => $listing->category_id,
            'remove_photos' => [$otherImage->id],
        ]));

        $response->assertSessionHasErrors('remove_photos.0');
        $this->assertModelExists($otherImage);
    }

    public function test_edit_form_shows_the_saved_values(): void
    {
        $listing = $this->bikeListing();

        $this->actingAs($listing->seller)->get(route('seller.listings.edit', $listing))
            ->assertOk()
            ->assertSee($listing->title)
            ->assertSee('value="Honda"', false);
    }

    public function test_another_seller_cannot_edit_update_or_delete_the_listing(): void
    {
        $listing = $this->bikeListing();
        $this->actingAs(User::factory()->seller()->create());

        $this->get(route('seller.listings.edit', $listing))->assertForbidden();
        $this->put(route('seller.listings.update', $listing), $this->bikeInput(['category_id' => $listing->category_id]))->assertForbidden();
        $this->delete(route('seller.listings.destroy', $listing))->assertForbidden();

        $this->assertModelExists($listing);
    }

    public function test_deleting_a_listing_removes_its_photo_files(): void
    {
        $listing = $this->bikeListing();
        ListingImage::factory()->for($listing)->create(['path' => 'listings/old.jpg']);
        Storage::disk('public')->put('listings/old.jpg', 'x');

        $response = $this->actingAs($listing->seller)->delete(route('seller.listings.destroy', $listing));

        $response->assertRedirect(route('seller.listings.index'));
        $this->assertModelMissing($listing);
        Storage::disk('public')->assertMissing('listings/old.jpg');
    }

    /**
     * A real one-pixel image, so the tests do not depend on how PHP's image
     * extension was built.
     */
    private function photo(string $name): File
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function bikeListing(): Listing
    {
        return Listing::factory()->approved()->for(Category::factory()->bike())->create([
            'details' => ['brand' => 'Honda', 'model' => 'Shine', 'year' => 2019, 'kilometres' => 20000, 'condition' => 'good'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bikeInput(array $overrides = []): array
    {
        return [
            'category_id' => $overrides['category_id'] ?? Category::factory()->bike()->create()->id,
            'title' => 'Yamaha FZ',
            'description' => 'Well looked after.',
            'type' => 'sale',
            'price' => 250000,
            'city_id' => City::factory()->create()->id,
            'address' => 'Traffic Chowk',
            'details' => ['brand' => 'Yamaha', 'model' => 'FZ', 'year' => 2020, 'kilometres' => 15000, 'condition' => 'good'],
            ...$overrides,
        ];
    }

    public function test_editing_a_rejected_listing_clears_the_reason_and_marks_it_as_changed(): void
    {
        $listing = Listing::factory()->create([
            'status' => ListingStatus::Rejected,
            'rejection_reason' => 'Blurred photos',
            'updated_at' => now()->subDay(),
        ]);

        $this->actingAs($listing->seller)->put(route('seller.listings.update', $listing), [
            'title' => $listing->title,
            'description' => $listing->description,
            'type' => 'sale',
            'price' => $listing->price,
            'city_id' => $listing->city_id,
            'address' => $listing->address,
        ])->assertRedirect(route('seller.listings.index'));

        $listing->refresh();
        $this->assertSame(ListingStatus::Pending, $listing->status);
        $this->assertNull($listing->rejection_reason);
        $this->assertTrue($listing->updated_at->isToday());
    }

    public function test_changing_only_photos_marks_the_listing_as_changed(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create(['updated_at' => now()->subDay()]);
        $image = $listing->images()->create(['path' => 'listings/old.jpg']);

        $this->actingAs($listing->seller)->put(route('seller.listings.update', $listing), [
            'title' => $listing->title,
            'description' => $listing->description,
            'type' => 'sale',
            'price' => $listing->price,
            'city_id' => $listing->city_id,
            'address' => $listing->address,
            'remove_photos' => [$image->id],
        ])->assertRedirect(route('seller.listings.index'));

        $this->assertModelMissing($image);
        $this->assertTrue($listing->refresh()->updated_at->isToday());
    }

    public function test_saves_the_small_copy_of_each_photo(): void
    {
        $this->actingAs(User::factory()->seller()->create())->post(route('seller.listings.store'), $this->bikeInput([
            'photos' => [$this->photo('front.jpg'), $this->photo('side.jpg')],
            'thumbnails' => [$this->photo('front.jpg'), $this->photo('side.jpg')],
        ]))->assertSessionHasNoErrors();

        $thumbnails = Listing::sole()->images->pluck('thumbnail_path')->filter()->unique();
        $this->assertCount(2, $thumbnails);
        Storage::disk('public')->assertExists($thumbnails->all());
    }

    public function test_small_copies_that_do_not_match_the_photos_are_not_used(): void
    {
        $this->actingAs(User::factory()->seller()->create())->post(route('seller.listings.store'), $this->bikeInput([
            'photos' => [$this->photo('front.jpg'), $this->photo('side.jpg')],
            'thumbnails' => [$this->photo('front.jpg')],
        ]))->assertSessionHasNoErrors();

        $this->assertSame([null, null], Listing::sole()->images->pluck('thumbnail_path')->all());
    }

    public function test_rejects_a_small_copy_that_is_not_a_small_image(): void
    {
        $this->actingAs(User::factory()->seller()->create())->post(route('seller.listings.store'), $this->bikeInput([
            'photos' => [$this->photo('front.jpg'), $this->photo('side.jpg')],
            'thumbnails' => [UploadedFile::fake()->create('shell.php', 5, 'text/x-php'), $this->photo('big.jpg')->size(201)],
        ]))->assertSessionHasErrors(['thumbnails.0', 'thumbnails.1']);

        $this->assertDatabaseEmpty('listings');
    }

    public function test_deleting_a_listing_also_removes_the_small_copies(): void
    {
        $listing = $this->bikeListing();
        $listing->images()->create(['path' => 'listings/a.jpg', 'thumbnail_path' => 'listings/thumbnails/a.jpg']);
        Storage::disk('public')->put('listings/thumbnails/a.jpg', 'x');

        $this->actingAs($listing->seller)->delete(route('seller.listings.destroy', $listing));

        Storage::disk('public')->assertMissing('listings/thumbnails/a.jpg');
    }

    public function test_posting_saves_coordinates_found_by_the_server_and_ignores_sent_ones(): void
    {
        $this->fakeAddress(26.4610, 87.2800);

        $this->actingAs(User::factory()->seller()->create())->post(route('seller.listings.store'), $this->bikeInput([
            'city_id' => $this->biratnagar()->id,
            'latitude' => 1,
            'longitude' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertSame([26.461, 87.28], [Listing::sole()->latitude, Listing::sole()->longitude]);
    }

    public function test_listing_is_posted_without_coordinates_when_the_lookup_fails(): void
    {
        config(['services.opencage.key' => 'secret-key']);
        Http::fake(['api.opencagedata.com/*' => Http::failedConnection()]);

        $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.listings.store'), $this->bikeInput())
            ->assertRedirect(route('seller.listings.index'));

        $this->assertNull(Listing::sole()->latitude);
    }

    public function test_editing_looks_up_the_place_again_only_when_the_address_changes(): void
    {
        $this->fakeAddress(26.4700, 87.2900);
        $listing = $this->bikeListing();
        $listing->update(['city_id' => $this->biratnagar()->id, 'address' => 'Traffic Chowk', 'latitude' => 26.4610, 'longitude' => 87.2800]);
        $input = $this->bikeInput(['category_id' => $listing->category_id, 'city_id' => $listing->city_id]);
        $this->actingAs($listing->seller);

        $this->put(route('seller.listings.update', $listing), $input)->assertSessionHasNoErrors();
        Http::assertNothingSent();
        $this->assertSame(26.461, $listing->refresh()->latitude);

        $this->put(route('seller.listings.update', $listing), [...$input, 'address' => 'Rani'])->assertSessionHasNoErrors();
        $this->assertSame(26.47, $listing->refresh()->latitude);
    }

    private function biratnagar(): City
    {
        return City::factory()->create(['name' => 'Biratnagar', 'latitude' => 26.4525, 'longitude' => 87.2718]);
    }

    private function fakeAddress(float $latitude, float $longitude): void
    {
        config(['services.opencage.key' => 'secret-key']);
        Http::fake(['api.opencagedata.com/*' => Http::response(['results' => [[
            'formatted' => 'A place',
            'geometry' => ['lat' => $latitude, 'lng' => $longitude],
            'components' => ['_type' => 'road'],
        ]]])]);
    }

    public function test_rejects_code_with_a_photo_name(): void
    {
        // Real files, because a fake one takes its type from its name.
        $upload = function (string $name, string $content): UploadedFile {
            $path = tempnam(sys_get_temp_dir(), 'kinbech');
            file_put_contents($path, $content);
            $this->beforeApplicationDestroyed(fn () => unlink($path));

            return new UploadedFile($path, $name, 'image/jpeg', test: true);
        };

        $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.listings.store'), $this->bikeInput(['photos' => [
                $upload('front.jpg', '<?php echo "hello"; ?>'),
                $upload('drawing.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            ]]))
            ->assertSessionHasErrors(['photos.0', 'photos.1']);

        $this->assertDatabaseEmpty('listings');
    }

    public function test_photo_is_stored_under_a_new_name(): void
    {
        $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.listings.store'), $this->bikeInput(['photos' => [$this->photo('../../shell.php.jpg')]]))
            ->assertSessionHasNoErrors();

        $this->assertMatchesRegularExpression('#^listings/\w{40}\.(jpg|png)$#', ListingImage::sole()->path);
    }
}
