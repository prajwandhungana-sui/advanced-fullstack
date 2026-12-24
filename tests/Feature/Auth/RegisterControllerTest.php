<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_signup_page_lists_cities_and_does_not_offer_the_admin_role(): void
    {
        City::factory()->create(['name' => 'Biratnagar']);

        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('Biratnagar')
            ->assertSee('value="buyer"', false)
            ->assertSee('value="seller"', false)
            ->assertDontSee('value="admin"', false);
    }

    public function test_buyer_can_sign_up_without_a_phone_number(): void
    {
        $city = City::factory()->create();

        $response = $this->post(route('register.store'), $this->validInput($city, ['email' => 'Asha@Example.com', 'phone' => '']));

        $response->assertRedirect(route('dashboard'));
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('asha@example.com', $user->email);
        $this->assertSame(UserRole::Buyer, $user->role);
        $this->assertTrue($user->city->is($city));
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_seller_phone_number_is_stored_without_formatting(): void
    {
        $response = $this->post(route('register.store'), $this->validInput(City::factory()->create(), [
            'role' => 'seller',
            'phone' => '+977 981-234 5678',
        ]));

        $response->assertRedirect(route('dashboard'));
        $user = User::sole();
        $this->assertSame(UserRole::Seller, $user->role);
        $this->assertSame('9812345678', $user->phone);
    }

    public function test_rejects_an_empty_form(): void
    {
        $response = $this->post(route('register.store'), []);

        $response->assertSessionHasErrors(['name', 'email', 'role', 'city_id', 'password']);
        $this->assertGuest();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_rejects_invalid_input(array $input, string $field, string $message): void
    {
        $response = $this->post(route('register.store'), $this->validInput(City::factory()->create(), $input));

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertDatabaseEmpty('users');
        $this->assertGuest();
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'admin role' => [['role' => 'admin'], 'role', 'Choose whether you want to buy or sell.'],
            'unknown role' => [['role' => 'owner'], 'role', 'Choose whether you want to buy or sell.'],
            'seller without phone' => [['role' => 'seller'], 'phone', 'Sellers need a mobile number.'],
            'malformed phone' => [['phone' => '12345'], 'phone', 'Enter a 10-digit Nepali mobile number, such as 9812345678.'],
            'unknown city' => [['city_id' => 999999], 'city_id', 'Choose a city from the list.'],
            'malformed email' => [['email' => 'asha'], 'email', 'The email field must be a valid email address.'],
            'short password' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password', 'The password field must be at least 8 characters.'],
            'password without a number' => [['password' => 'secretword', 'password_confirmation' => 'secretword'], 'password', 'The password field must contain at least one number.'],
            'password mismatch' => [['password_confirmation' => 'different123'], 'password', 'The password field confirmation does not match.'],
        ];
    }

    public function test_rejects_an_email_already_in_use_in_any_letter_case(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);

        $response = $this->post(route('register.store'), $this->validInput(City::factory()->create(), ['email' => 'ASHA@example.com']));

        $response->assertSessionHasErrors(['email' => 'An account with this email already exists.']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_signed_in_user_is_redirected_away_from_signup(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('register'));

        $response->assertRedirect(route('dashboard'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(City $city, array $overrides = []): array
    {
        return [
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'role' => 'buyer',
            'city_id' => $city->id,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            ...$overrides,
        ];
    }

    public function test_new_buyer_returns_to_the_listing_they_came_from(): void
    {
        $listing = Listing::factory()->approved()->create();

        $this->get(route('register', ['listing' => $listing->id]))->assertOk();
        $response = $this->post(route('register.store'), [
            'name' => 'Sita Rai',
            'email' => 'sita@example.com',
            'role' => 'buyer',
            'city_id' => $listing->city_id,
            'password' => 'password1',
            'password_confirmation' => 'password1',
        ]);

        $response->assertRedirect(route('listings.show', $listing));
    }

    public function test_signup_is_refused_after_ten_tries_in_a_minute(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('register.store'))->assertRedirect();
        }

        $this->post(route('register.store'))->assertTooManyRequests()->assertSee('Too many tries');
    }

    public function test_form_opens_again_after_receiving_lists_instead_of_text(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), ['name' => ['a'], 'email' => ['b'], 'phone' => ['c'], 'city_id' => ['d'], 'role' => ['e']])
            ->assertRedirect(route('register'));

        $this->get(route('register'))->assertOk()->assertSee('The name field must be a string.');
    }
}
