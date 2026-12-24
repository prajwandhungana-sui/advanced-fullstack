<?php

namespace Tests\Feature\Seller;

use App\Models\City;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AddressLookupControllerTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.opencage.key' => 'secret-key']);
        $this->city = City::factory()->create(['name' => 'Biratnagar', 'latitude' => 26.4525, 'longitude' => 87.2718]);
    }

    public function test_seller_sees_the_place_that_was_found_but_never_the_key(): void
    {
        Http::fake(['api.opencagedata.com/*' => Http::response($this->answer())]);

        $response = $this->lookUp('Traffic Chowk');

        $response->assertOk()->assertExactJson(['found' => true, 'label' => 'Traffic Chowk, Biratnagar, Nepal']);
        Http::assertSent(fn (Request $request): bool => $request['q'] === 'Traffic Chowk, Biratnagar, Nepal' && $request['countrycode'] === 'np');
    }

    public function test_same_address_is_only_asked_once(): void
    {
        Http::fake(['api.opencagedata.com/*' => Http::response($this->answer())]);

        $this->lookUp('Traffic Chowk')->assertJson(['found' => true]);
        $this->lookUp(' traffic chowk ')->assertJson(['found' => true]);

        Http::assertSentCount(1);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('uselessAnswers')]
    public function test_useless_answers_count_as_not_found_and_are_remembered(array $body): void
    {
        Http::fake(['api.opencagedata.com/*' => Http::response($body)]);

        $this->lookUp('Somewhere')->assertOk()->assertExactJson(['found' => false, 'label' => null]);
        $this->lookUp('Somewhere')->assertJson(['found' => false]);

        Http::assertSentCount(1);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function uselessAnswers(): array
    {
        return [
            'no results' => [['results' => []]],
            'only the city was recognised' => [self::answer(type: 'city')],
            'a place in another city' => [self::answer(latitude: 27.7172, longitude: 85.3240)],
        ];
    }

    public function test_failure_is_not_remembered_and_the_key_is_not_logged(): void
    {
        Log::spy();
        Http::fakeSequence('api.opencagedata.com/*')->pushStatus(402)->pushFailedConnection()->push($this->answer());

        $this->lookUp('Traffic Chowk')->assertOk()->assertJson(['found' => false]);
        $this->lookUp('Traffic Chowk')->assertOk()->assertJson(['found' => false]);
        $this->lookUp('Traffic Chowk')->assertOk()->assertJson(['found' => true]);

        Log::shouldHaveReceived('warning')->twice()
            ->withArgs(fn (string $message, array $context = []): bool => ! str_contains($message.json_encode($context), 'secret-key'));
    }

    public function test_nothing_is_sent_without_a_key(): void
    {
        config(['services.opencage.key' => null]);

        $this->lookUp('Traffic Chowk')->assertOk()->assertJson(['found' => false]);

        Http::assertNothingSent();
    }

    public function test_address_and_city_are_required(): void
    {
        $this->actingAs(User::factory()->seller()->create())
            ->postJson(route('seller.address-lookups.store'), ['city_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id', 'address']);
    }

    public function test_only_sellers_can_look_up_addresses(): void
    {
        $input = ['city_id' => $this->city->id, 'address' => 'Traffic Chowk'];

        $this->postJson(route('seller.address-lookups.store'), $input)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson(route('seller.address-lookups.store'), $input)->assertForbidden();
    }

    public function test_too_many_lookups_are_refused(): void
    {
        Http::fake(['api.opencagedata.com/*' => Http::response($this->answer())]);
        $this->actingAs(User::factory()->seller()->create());
        $input = ['city_id' => $this->city->id, 'address' => 'Traffic Chowk'];

        foreach (range(1, 20) as $try) {
            $this->postJson(route('seller.address-lookups.store'), $input)->assertOk();
        }

        $this->postJson(route('seller.address-lookups.store'), $input)->assertTooManyRequests();
    }

    private function lookUp(string $address): TestResponse
    {
        return $this->actingAs(User::factory()->seller()->create())
            ->postJson(route('seller.address-lookups.store'), ['city_id' => $this->city->id, 'address' => $address]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function answer(string $type = 'road', float $latitude = 26.4610, float $longitude = 87.2800): array
    {
        return ['results' => [[
            'formatted' => 'Traffic Chowk, Biratnagar, Nepal',
            'geometry' => ['lat' => $latitude, 'lng' => $longitude],
            'components' => ['_type' => $type],
        ]]];
    }
}
